import argparse
import concurrent.futures
import http.cookiejar
import io
import json
import re
import secrets
import time
import urllib.error
import urllib.parse
import urllib.request
import zipfile


PASSWORD = "HelpdeskDemo2026!"
DOCX_MIME = "application/vnd.openxmlformats-officedocument.wordprocessingml.document"


class RedirectHandler(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, request, response, code, message, headers, target):
        return None


class Browser:
    def __init__(self, base):
        self.base = base
        self.opener = urllib.request.build_opener(
            RedirectHandler(), urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar())
        )

    def request(self, path, fields=None, files=()):
        data, headers = None, {}
        if fields is not None and files:
            boundary = secrets.token_hex(16)
            lines = []
            for key, value in fields.items():
                lines.append(
                    f"--{boundary}\r\nContent-Disposition: form-data; name=\"{key}\"\r\n\r\n{value}\r\n".encode()
                )
            for name, contents in files:
                lines += [
                    f"--{boundary}\r\nContent-Disposition: form-data; name=\"files[]\"; filename=\"{name}\"\r\n\r\n".encode(),
                    contents,
                    b"\r\n",
                ]
            lines.append(f"--{boundary}--\r\n".encode())
            data = b"".join(lines)
            headers["Content-Type"] = f"multipart/form-data; boundary={boundary}"
        elif fields is not None:
            data = urllib.parse.urlencode(fields).encode()
        request = urllib.request.Request(urllib.parse.urljoin(self.base, path), data=data, headers=headers)
        try:
            response = self.opener.open(request, timeout=10)
        except urllib.error.HTTPError as error:
            response = error
        with response:
            return response.code, response.headers, response.read()

    def token(self, path):
        code, _, body = self.request(path)
        assert code == 200, (path, code, body[:300])
        return re.search(rb'name="csrf" value="([a-f0-9]+)"', body).group(1).decode()

    def post(self, path, fields, files=(), form=None):
        return self.request(path, {"csrf": self.token(form or path), **fields}, files)

    def login(self, email, password=PASSWORD):
        return self.post("?page=login", {"email": email, "password": password})


class Checks:
    def __init__(self):
        self.count = 0

    def response(self, name, result, status, includes="", excludes=""):
        code, headers, body = result
        assert code == status, f"{name}: HTTP {code} instead of {status}"
        if includes:
            assert includes.encode() in body, f"{name}: missing {includes!r}"
        if excludes:
            assert excludes.encode() not in body, f"{name}: unexpectedly contains {excludes!r}"
        self.count += 1
        print(f"PASS {name}", flush=True)
        return headers, body

    def check(self, name, condition):
        assert condition, name
        self.count += 1
        print(f"PASS {name}", flush=True)


def run(base, performance=False):
    checks = Checks()
    response = checks.response
    check = checks.check
    suffix = secrets.token_hex(4)
    customer_email = f"test-{suffix}@helpdesk.test"
    customer_info = {
        "full_name": "Khách hàng kiểm thử", "email": customer_email,
        "password": PASSWORD, "confirm": PASSWORD,
    }
    guest, customer, stranger, lead, agent, agent2, admin = [Browser(base) for _ in range(7)]
    response("US01 shared Vietnamese layout", guest.request("?page=login"), 200, 'lang="vi"')
    response("US05 guest redirected", guest.request("?page=users"), 303)
    response("NFR1 POST without CSRF", guest.request("?page=login", {}), 403)
    response("US02 register", guest.post("?page=register", customer_info), 303)
    response("Registration rejects invalid UTF-8 in name", guest.post("?page=register", {
        **customer_info, "full_name": b"Test \xff\xfe",
    }), 422, "Nhập họ tên")
    response("US02 duplicate email", guest.post("?page=register", customer_info), 422, "Email đã được sử dụng")
    response("US03 invalid password", guest.login(customer_email, "incorrect"), 422, "Email hoặc mật khẩu không đúng")
    for client, email, home in (
        (customer, customer_email, "tickets"), (stranger, "customer2@helpdesk.test", "tickets"),
        (lead, "lead@helpdesk.test", "dashboard"), (agent, "agent1@helpdesk.test", "queue"),
        (agent2, "agent2@helpdesk.test", "queue"), (admin, "admin@helpdesk.test", "dashboard"),
    ):
        headers, _ = response(f"US03 login {email}", client.login(email), 303)
        check(f"US03 correct landing {home}", f"page={home}" in headers["Location"])

    _, denied = response("US05 staff admin access blocked for Customer", customer.request("?page=users"), 403)
    check("Forbidden page returns to the Customer home",
        re.search(rb'href="[^"]*\?page=tickets">Quay v', denied) is not None)
    _, settings = response("Daily dispatch schedule is visible to Admin", admin.request("?page=users"), 200, "07:00 đến 21:00")
    dispatch_was_enabled = b'name="enabled" value="0"' in settings
    response("Lead cannot change auto dispatch", lead.post("?page=users", {"action": "team_dispatch", "enabled": "0"}, form="?page=dashboard"), 403)
    response("Admin can pause auto dispatch", admin.post("?page=users", {"action": "team_dispatch", "enabled": "0"}), 303)
    response("Auto dispatch pause is shown", admin.request("?page=users"), 200, "Đã tạm dừng")
    response("US10 empty ticket list", customer.request("?page=tickets"), 200, "Bạn chưa có yêu cầu nào")
    response("US06 user search", admin.request("?page=users&q=agent&role=agent"), 200, "agent1@helpdesk.test")
    account = f"staff-{suffix}@helpdesk.test"
    response("US06 Admin creates Agent", admin.post("?page=users", {
        "action": "save", "email": account, "role": "agent", "full_name": "Agent kiểm thử", "password": PASSWORD,
    }), 303)
    other = Browser(base)
    response("US06 new Agent can sign in", other.login(account), 303)
    _, accounts = response("US06 account management row", admin.request(f"?page=users&q={account}"), 200, account)
    user_id = re.search(rb"page=users&amp;edit=(\d+)", accounts).group(1).decode()
    response("US06 lock user", admin.post("?page=users", {"action": "active", "id": user_id, "active": "0"}), 303)
    response("US06 locked user denied", Browser(base).login(account), 422, "Tài khoản đã bị khóa")
    response("US06 Admin cannot lock self", admin.post("?page=users", {"action": "active", "id": "1", "active": "0"}), 422)
    response("User activation reports a missing record", admin.post("?page=users", {"action": "active", "id": "0", "active": "1"}), 404)
    response("Category activation reports a missing record", admin.post("?page=categories", {"action": "active", "id": "0", "active": "1"}), 404)
    response("Category edit reports a missing record", admin.post("?page=categories", {
        "action": "save", "id": "4294967295", "name": "Danh mục kiểm thử",
    }), 404)
    category = f"Danh mục {suffix}"
    response("US07 new category", admin.post("?page=categories", {"action": "save", "name": category}), 303)
    response("US07 active category in new ticket form", customer.request("?page=new"), 200, category)
    _, category_page = response("US07 category is listed", admin.request("?page=categories"), 200, category)
    delete_link = rf'page=categories&amp;delete=(\d+)" aria-label="Xóa danh mục {re.escape(category)}'
    category_id = re.search(delete_link.encode(), category_page).group(1).decode()
    delete_category = {"action": "delete", "id": category_id}
    response("US07 customer cannot delete a category", customer.post("?page=categories", delete_category, form="?page=new"), 403)
    response("US07 Admin deletes unused category", admin.post(f"?page=categories&delete={category_id}", delete_category), 303)
    response("US07 deleted category removed from ticket filter", customer.request("?page=tickets"), 200, excludes=category)
    create = {"title": f"Máy in kiểm thử {suffix}", "description": "Thiết bị báo lỗi khi in.", "category_id": "1", "priority_id": "1"}
    response("US08 input validation", customer.post("?page=new", {**create, "title": ""}), 422, create["description"])
    response("Ticket rejects invalid UTF-8", customer.post("?page=new", {
        **create, "title": b"Title \xff", "description": b"Description \xfe",
    }), 422, "Nhập mô tả hợp lệ")
    response("US09 rejects unsupported file", customer.post("?page=new", create, [("evidence.csv", b"demo evidence")]), 422, "evidence.csv")
    word_file = io.BytesIO()
    with zipfile.ZipFile(word_file, "w") as package:
        package.writestr("[Content_Types].xml", '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"/>')
        package.writestr("word/document.xml", '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body/></w:document>')
    headers, _ = response("US08 creates ticket with attachments", customer.post("?page=new", create, [
        ("evidence.txt", b"demo evidence"), ("document.docx", word_file.getvalue()), ("a" * 260 + ".txt", b"long name"),
    ]), 303)
    ticket = headers["Location"]
    response("US07 Admin cannot delete a used category", admin.post("?page=categories&delete=1", {"action": "delete", "id": "1"}), 422, "Hãy dùng Ẩn")
    _, details = response("US11 ticket details and initial audit entry", customer.request(ticket), 200, "Tạo ticket")
    check("Customer sees progress, pending assignment and response deadline", all(
        label.encode() in details for label in ("Tiến độ yêu cầu", "Chưa giao", "Hạn phản hồi đầu tiên (SLA)")))
    code = re.search(rb"HD-\d{6}", details).group().decode()
    response("Chat entry is visible to customers", customer.request("?page=tickets"), 200, "Mở Trợ lý Helpdesk")
    response("Chat requires an authenticated session", guest.request("?page=assistant", {"message": code}), 401)
    response("Chat requires customer role", admin.post("?page=assistant", {"message": code}, form="?page=dashboard"), 403)
    response("Chat requires CSRF", customer.request("?page=assistant", {"message": code}), 403)
    response("Chat rejects GET", customer.request("?page=assistant"), 405)
    _, chat_payload = response("Chat returns the customer's live ticket status",
        customer.post("?page=assistant", {"message": code}, form=ticket), 200, code)
    chat_reply = json.loads(chat_payload)
    check("Chat links to the customer's ticket and reports its actual deadline",
        chat_reply["mode"] == "ticket" and chat_reply["action"]["url"] == ticket
        and "Hạn giải quyết" in chat_reply["reply"])
    response("Chat refuses rapid repeated requests",
        customer.post("?page=assistant", {"message": code}, form=ticket), 429)
    _, unauthorized_chat = response("Chat does not disclose another customer's ticket",
        stranger.post("?page=assistant", {"message": f"Xin hỏi mã {code}"}, form="?page=tickets"),
        200, "Trợ lý Helpdesk chưa thấy mã này", excludes=code)
    check("Chat offers only the ticket list for an inaccessible ticket",
        json.loads(unauthorized_chat)["action"]["url"].endswith("?page=tickets"))
    attachments = [match.decode().replace("&amp;", "&") for match in
        re.findall(rb'href="([^"]*/index\.php\?page=download&amp;id=\d+)"', details)]
    attachment, word_attachment, long_attachment = attachments
    word_headers, _ = response("Word attachment downloads", customer.request(word_attachment), 200)
    check("Word attachment has its canonical MIME type", word_headers.get_content_type() == DOCX_MIME)
    long_headers, _ = response("Long filename attachment downloads", customer.request(long_attachment), 200, "long name")
    long_name = urllib.parse.unquote(long_headers["Content-Disposition"].split("UTF-8''", 1)[1])
    check("Long filename keeps its extension within 255 characters", long_name.endswith(".txt") and len(long_name) == 255)
    response("Date filtering accepts the maximum inclusive date",
        customer.request(f"?page=tickets&q={code}&to=9999-12-31"), 200, create["title"])
    response("US09 authorized download", customer.request(attachment), 200, "demo evidence")
    response("US09 another Customer cannot download", stranger.request(attachment), 403)
    response("US09 guest cannot download", guest.request(attachment), 303)
    response("US05 another Customer cannot view detail", stranger.request(ticket), 403)
    response("US20 Customer search scoped", stranger.request(f"?page=tickets&q={code}"), 200, excludes=create["title"])
    response("US19 agent unassigned queue and badges", agent.request("?page=queue&queue=unassigned"), 200, code)
    response("US23 Lead notified when ticket is created", lead.request("?page=notifications"), 200, f"Yêu cầu mới {code}")
    _, assignment = response("US17 selector shows agent workload", lead.request(ticket), 200, "đang mở")
    agent_id = re.search(rb'<option value="(\d+)">Tr\xe1\xba\xa7n Anh Chi', assignment).group(1).decode()
    response("US17 Lead assigns ticket", lead.post(ticket, {"action": "assign", "assignee_id": agent_id}), 303)
    response("US23 assigned Agent notified", agent.request("?page=notifications"), 200, f"Bạn được giao {code}")
    response("Customer sees assignment notification", customer.request("?page=notifications"), 200, f"Yêu cầu {code} đã có người xử lý.")
    response("Other Customer cannot see assignment notification", stranger.request("?page=notifications"), 200, excludes=f"Yêu cầu {code} đã có người xử lý.")
    response("Assigned agent name is shown to customer", customer.request(ticket), 200, "Trần Anh Chi")
    response("US05 other Agent cannot view assigned ticket", agent2.request(ticket), 403)
    response("US14 invalid new-to-closed transition", agent.post(ticket, {"action": "status", "status": "closed"}), 403)
    response("US14 Agent begins work", agent.post(ticket, {"action": "status", "status": "in_progress"}), 303)
    response("US13 internal note", agent.post(ticket, {"action": "comment", "internal": "1", "body": "Nội dung nội bộ QA"}), 303)
    response("US13 internal note visible to staff", lead.request(ticket), 200, "Nội dung nội bộ QA")
    response("US13 internal note hidden from Customer", customer.request(ticket), 200, excludes="Nội dung nội bộ QA")
    response("US14 waiting transition with question", agent.post(ticket, {"action": "status", "status": "waiting", "note": "Bạn đã thử lại chưa?"}), 303)
    response("Customer sees reply prompt", customer.request(ticket), 200, 'href="#ticket-reply"')
    response("Customer knows more information is needed", customer.request("?page=notifications"), 200, f"Yêu cầu {code} cần bạn bổ sung thông tin.")
    response("US12 Customer public reply", customer.post(ticket, {"action": "comment", "body": "<b>Đã thử lại</b>"}), 303)
    response("US12 escaped public reply", agent.request(ticket), 200, "&lt;b&gt;Đã thử lại&lt;/b&gt;", "<b>Đã thử lại</b>")
    response("US14 solution note required", agent.post(ticket, {"action": "status", "status": "resolved"}), 422, "Bắt buộc nhập giải pháp")
    resolve = {"action": "status", "status": "resolved", "note": "Đã cập nhật trình điều khiển."}
    response("US14 resolves ticket", agent.post(ticket, resolve), 303)
    response("Customer can go to resolution confirmation", customer.request(ticket), 200, 'href="#ticket-status"')
    response("Customer sees solution notification", customer.request("?page=notifications"), 200, f"Yêu cầu {code} đã có giải pháp.")
    response("US22 resolved ticket shows SLA result", customer.request(ticket), 200, "Đạt SLA")
    response("US16 Customer reopens resolved ticket", customer.post(ticket, {"action": "status", "status": "in_progress", "note": "Lỗi còn xảy ra."}), 303)
    response("US14 resolves reopened ticket", agent.post(ticket, resolve), 303)
    response("US16 Customer confirms closure", customer.post(ticket, {
        "action": "status", "status": "closed", "note": "Nội dung nhập nhầm khi đóng",
    }), 303)
    response("Closure does not publish a reopening note", customer.request(ticket), 200,
        excludes="Nội dung nhập nhầm khi đóng")
    response("US12 closed ticket rejects new comments", customer.post(ticket, {"action": "comment", "body": "Cập nhật"}), 403)
    response("US25 rating", customer.post(ticket, {"action": "rate", "stars": 5, "rating_comment": "Cảm ơn."}), 303)
    response("US25 duplicate rating", customer.post(ticket, {"action": "rate", "stars": 4}), 409)
    response("US15 audit trail retained", lead.request(ticket), 200, "Lịch sử thay đổi")
    response("US20 combined search and filters", lead.request(f"?page=all&q={code}&status=closed&priority=1"), 200, create["title"])
    response("US20 filters exclude mismatched status", lead.request(f"?page=all&q={code}&status=new"), 200, excludes=create["title"])
    response("US21 rejects invalid SLA", admin.post("?page=sla", {"id": "1", "response_hours": 3, "resolve_hours": 2}), 422)
    response("US21 updates configuration", admin.post("?page=sla", {"id": "1", "response_hours": 1, "resolve_hours": 4}), 303)
    response("US26 Lead dashboard", lead.request("?page=dashboard&days=7"), 200, "Yêu cầu theo trạng thái")
    response("US26 Agent dashboard", agent.request("?page=dashboard"), 200, "Các yêu cầu được giao cho bạn.")
    response("US26 overdue drill-down", lead.request("?page=all&sla=overdue"), 200, "Quá hạn SLA")
    response("US27 report", lead.request("?page=report"), 200, "Hiệu suất nhân viên")
    _, csv = response("US27 CSV export", lead.request("?page=csv"), 200, "Tỷ lệ đạt SLA")
    check("US27 UTF-8 BOM", csv.startswith(b"\xef\xbb\xbf"))

    headers, _ = response("US18 creates unassigned ticket", customer.post("?page=new", {**create, "title": f"Claim test {suffix}"}), 303)
    unassigned = headers["Location"]
    tokens = [(client, client.token(unassigned)) for client in [agent, agent2]]
    with concurrent.futures.ThreadPoolExecutor(max_workers=2) as executor:
        outcomes = list(executor.map(lambda pair: pair[0].request(unassigned, {"csrf": pair[1], "action": "claim"}), tokens))
    check("US18 competing Agent claims have one winner", sorted(item[0] for item in outcomes) == [303, 409])
    _, claim_details = response("Customer sees claimed ticket", customer.request(unassigned), 200, "Đã có người xử lý")
    claimed_code = re.search(rb'class="eyebrow">(HD-\d{6})</div>', claim_details).group(1).decode()
    _, claim_notices = response("Customer is notified after an Agent claims", customer.request("?page=notifications"), 200, f"Yêu cầu {claimed_code} đã có người xử lý.")
    check("Competing claims create one Customer notification", claim_notices.split(b'<main', 1)[1].count(
        f"Yêu cầu {claimed_code} đã có người xử lý.".encode()) == 1)

    _, reset = response("US04 request demo reset link", guest.post("?page=forgot", {"email": customer_email}), 200, "Mở liên kết")
    link = re.search(rb'href="([^"]*/index\.php\?page=reset&amp;token=[a-f0-9]+)"', reset).group(1).decode().replace("&amp;", "&")
    response("US04 reset password", guest.post(link, {"password": PASSWORD, "confirm": PASSWORD}), 303)
    response("US04 token cannot be reused", guest.request(link), 400, "Liên kết không còn hiệu lực")
    response("US04 change password from profile", customer.post("?page=profile", {"current": PASSWORD, "password": PASSWORD, "confirm": PASSWORD}), 303)
    response("US03 logout", customer.post("?page=logout", {}, form="?page=profile"), 303)
    response("US03 logged out session denied", customer.request("?page=tickets"), 303)
    if dispatch_was_enabled:
        response("Admin can enable team dispatch again", admin.post("?page=users", {"action": "team_dispatch", "enabled": "1"}), 303)
        response("Auto dispatch is shown as enabled", admin.request("?page=users"), 200, "Đang bật")
    if performance:
        start = time.monotonic()
        result = lead.request("?page=all")
        elapsed = time.monotonic() - start
        response("NFR3 paginated list", result, 200, "Tất cả yêu cầu")
        check(f"NFR3 list within two seconds ({elapsed:.3f} s)", elapsed < 2)
    print(f"{checks.count} checks passed", flush=True)


if __name__ == "__main__":
    parser = argparse.ArgumentParser()
    parser.add_argument("base", help="Isolated demo application URL, including index.php")
    parser.add_argument("--performance", action="store_true")
    args = parser.parse_args()
    run(args.base, args.performance)
