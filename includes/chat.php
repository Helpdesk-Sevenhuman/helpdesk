<?php
declare(strict_types=1);

function sendChatJson(int $status, array $data): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function serveHelpdeskChat(): never
{
    global $config;
    try {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Allow: POST');
            sendChatJson(405, ['error'=>'Phương thức không được hỗ trợ.']);
        }
        $customer = user();
        if (!$customer) {
            sendChatJson(401, ['error'=>'Phiên đăng nhập đã hết. Bạn đăng nhập lại để tiếp tục nhé.']);
        }
        if ($customer['role'] !== 'customer' || !hash_equals(csrf(), posted('csrf'))) {
            sendChatJson(403, ['error'=>'Không thể gửi tin nhắn. Bạn thử tải lại trang nhé.']);
        }
        $message = posted('message');
        $previous = posted('previous');
        if ($message === '' || strlen($message) > 4800 || !mb_check_encoding($message, 'UTF-8')
            || mb_strlen($message) > 1000) {
            sendChatJson(422, ['error'=>'Bạn nhập câu hỏi từ 1 đến 1.000 ký tự nhé.']);
        }
        if (strlen($previous) > 4800 || !mb_check_encoding($previous, 'UTF-8') || mb_strlen($previous) > 1000) {
            $previous = '';
        }
        $now = microtime(true);
        $recent = array_values(array_filter($_SESSION['chat_requests'] ?? [], static fn ($time) => $time > $now - 60));
        if (count($recent) >= 15 || ($recent && end($recent) > $now - 0.75)) {
            sendChatJson(429, ['error'=>'Bạn gửi hơi nhanh. Đợi một chút rồi thử lại nhé.']);
        }
        $_SESSION['chat_requests'] = [...$recent, $now];
        session_write_close();
        sendChatJson(200, helpdeskChatReply($message, $previous, (int)$customer['id'], trim((string)$config['chat_model'])));
    } catch (Throwable $error) {
        logError('Helpdesk Chat: ' . get_class($error));
        sendChatJson(500, ['error'=>'Trợ lý đang gặp lỗi. Bạn thử lại hoặc mở Ticket của tôi nhé.']);
    }
}

function chatFold(string $message): string
{
    $groups = [
        'a'=>'àáạảãâầấậẩẫăằắặẳẵ', 'e'=>'èéẹẻẽêềếệểễ', 'i'=>'ìíịỉĩ', 'o'=>'òóọỏõôồốộổỗơờớợởỡ',
        'u'=>'ùúụủũưừứựửữ', 'y'=>'ỳýỵỷỹ', 'd'=>'đ',
    ];
    $map = [];
    foreach ($groups as $letter=>$accented) {
        foreach (mb_str_split($accented) as $character) {
            $map[$character] = $letter;
        }
    }
    $message = strtr(mb_strtolower($message), $map);
    $message = preg_replace('/\p{M}+/u', '', $message);
    return trim(preg_replace('/[^a-z0-9]+/', ' ', $message));
}

function chatKnowledge(): array
{
    return [
        'prepare'=>['/\b(ghi gi|viet gi|mo ta the nao|can thong tin gi|can cung cap gi)\b/',
            'Bạn ghi tên thiết bị hoặc phần mềm, vị trí, thời điểm xảy ra, thông báo lỗi và các bước đã thử. Nếu lỗi lặp lại, ghi rõ thao tác làm lỗi xuất hiện. Bạn có thể đính kèm ảnh đã che thông tin riêng tư rồi gửi qua Tạo yêu cầu.', 'new'],
        'attach'=>['/\b(dinh kem|tep|file|anh chup|upload)\b/',
            'Bạn có thể đính kèm tối đa 3 tệp mỗi lần gửi, mỗi tệp tối đa 5 MB. Helpdesk nhận JPG, PNG, PDF, DOCX và TXT. Bạn cũng có thể thêm tệp khi bình luận trong ticket còn mở.', 'tickets'],
        'reply'=>['/\b(tra loi|binh luan|bo sung|cho phan hoi|nhan tin|nhan (cho|voi)|trao doi|lien he|gui (them|thong tin)|gap nguoi)\b/',
            'Mở Ticket của tôi, chọn yêu cầu và viết vào ô Bình luận để trao đổi với nhân viên hỗ trợ. Nếu ticket đang Chờ phản hồi, bình luận của bạn đưa ticket trở lại Đang xử lý.', 'tickets'],
        'assign'=>['/\b(phan cong|ai (dang )?(xu ly|ho tro|phu trach)|giao (ticket|yeu cau)|cho (nguoi|nhan vien)|chua giao|chua ai nhan|ngoai gio|may gio|khung gio)\b/',
            'Khi phân công tự động đang bật, yêu cầu mới được giao trong khoảng 07:00 đến trước 21:00 giờ Việt Nam cho nhân viên đang hoạt động có ít ticket mở nhất. Nếu ngoài giờ hoặc chưa có nhân viên phù hợp, ticket vào hàng Chưa giao. Bạn xem người xử lý ở phần Tiến độ yêu cầu.', 'tickets'],
        'sla'=>['/\b(sla|bao lau|qua han|han (phan hoi|giai quyet|xu ly)|gap|khan cap|thoi han|thoi gian)\b/',
            'Mỗi ticket có hạn phản hồi và hạn giải quyết riêng, dựa trên mức ưu tiên. Bạn mở Tiến độ yêu cầu để xem hạn cụ thể. Nếu yêu cầu khẩn có ảnh hưởng lớn, ghi rõ mức ảnh hưởng trong ticket để đội hỗ trợ có đủ thông tin.', 'tickets'],
        'close'=>['/\b(mo lai|dong|xac nhan|danh gia|cham diem|bao xong|chua xong)\b/',
            'Khi yêu cầu được giải quyết, bạn có thể đọc giải pháp, chọn Xác nhận đã xong và gửi đánh giá. Nếu vấn đề còn tiếp diễn, chọn Mở lại trong vòng 7 ngày kể từ khi ticket được đánh dấu Đã giải quyết.', 'tickets'],
        'create'=>['/\b(tao|gui|mo|lap|dang|nhap) (mot )?(ticket|yeu cau|phieu)|\bbao loi\b/',
            'Vào Tạo yêu cầu, nhập tiêu đề và mô tả, chọn danh mục và mức ưu tiên rồi bấm Gửi yêu cầu. Helpdesk cấp mã HD để bạn theo dõi ngay sau khi gửi.', 'new'],
        'status'=>['/\b(tien do|trang thai|theo doi|kiem tra (ticket|yeu cau)|tra cuu|den dau|da (giai quyet|xu ly|tiep nhan|phan hoi)|thong bao|ticket cua toi)\b/',
            'Mở Ticket của tôi, tìm theo mã hoặc tiêu đề, rồi xem Tiến độ yêu cầu và Dòng thời gian. Chuông thông báo giúp bạn mở lại ticket khi có cập nhật. Nếu gửi mã HD ở đây, mình có thể kiểm tra tiến độ của ticket thuộc tài khoản bạn.', 'tickets'],
        'account'=>['/\b(mat khau|dang nhap|google|ho so|quen mk|avatar)\b/',
            'Trong menu avatar, mở Hồ sơ để sửa tên, đổi ảnh hoặc đổi mật khẩu. Nếu đã quên mật khẩu, dùng liên kết Quên mật khẩu ở trang đăng nhập. Không gửi mật khẩu hoặc mã xác minh trong chat.', 'profile'],
        'printer'=>['/\b(may in|ket giay|giay ket)\b/',
            'Dừng gửi thêm lệnh in. Ghi lại mã lỗi trên màn hình máy in, mẫu máy và việc sự cố xảy ra với một hay nhiều tài liệu. Gửi thông tin đó qua Tạo yêu cầu để kỹ thuật kiểm tra.', 'new'],
        'network'=>['/\b(wi fi|mat mang|mat ket noi|khong vao duoc mang)\b/',
            'Xem biểu tượng mạng có báo mất kết nối không và hỏi xem thiết bị khác gần đó có gặp cùng lỗi không. Ghi thời điểm, khu vực và thông báo lỗi vào yêu cầu hỗ trợ.', 'new'],
    ];
}

function chatStyle(string $folded): string
{
    return match (true) {
        preg_match('/^(xin )?(chao )?anh (muon|can|co|hoi|dang|gui)\b/', $folded) === 1=>'anh',
        preg_match('/^(xin )?(chao )?chi (muon|can|co|hoi|dang|gui)\b/', $folded) === 1=>'chị',
        preg_match('/\b(kinh chao|kinh gui|quy bo phan|xin vui long|xin hoi|xin ho tro)\b/', $folded) === 1=>'formal',
        preg_match('/\b(tui|minh|hong|ko|khum|hen|nha|zay)\b/', $folded) === 1=>'casual',
        default=>'neutral',
    };
}

function chatTone(string $reply, string $style): string
{
    if ($style === 'anh' || $style === 'chị') {
        $address = $style === 'anh' ? 'Anh' : 'Chị';
        $reply = strtr($reply, ['Bạn'=>$address, 'bạn'=>$style, 'Mình'=>'Em', 'mình'=>'em']);
        return 'Dạ, ' . mb_strtolower(mb_substr($reply, 0, 1)) . mb_substr($reply, 1);
    }
    return match ($style) {
        'formal'=>strtr($reply, ['Mình'=>'Trợ lý Helpdesk', 'mình'=>'trợ lý Helpdesk']),
        'casual'=>str_ends_with($reply, '.') && !str_ends_with($reply, ' nhé.')
            ? substr($reply, 0, -1) . ' nhé.' : $reply,
        default=>$reply,
    };
}

function chatLink(string $page, array $params = []): array
{
    return [
        'label'=>match ($page) {
            'new'=>'Tạo yêu cầu', 'ticket'=>'Mở chi tiết ticket', 'profile'=>'Mở hồ sơ', default=>'Ticket của tôi',
        },
        'url'=>url($page, $params),
    ];
}

function chatTicketReply(string $code, int $customerId, string $style = 'neutral'): array
{
    $record = sql('SELECT t.id,t.code,t.status,t.assignee_id,t.first_response_at,t.sla_response_due,
        t.sla_resolve_due,u.full_name AS assignee,
        (SELECT MAX(c.created_at) FROM ticket_comments c
          WHERE c.ticket_id=t.id AND c.is_internal=0 AND c.user_id<>t.customer_id) AS last_public_reply
        FROM tickets t LEFT JOIN users u ON u.id=t.assignee_id
        WHERE t.code=? AND t.customer_id=?', [$code, $customerId])->fetch();
    if (!$record) {
        return ['reply'=>chatTone('Mình chưa thấy mã này trong Ticket của tôi. Bạn kiểm tra lại mã HD hoặc mở danh sách để tìm theo tiêu đề nhé.', $style),
            'action'=>chatLink('tickets')];
    }
    $status = customerTicketStatus($record);
    $assignee = $record['assignee'] ?: 'Chưa giao';
    $response = $record['first_response_at']
        ? 'Bắt đầu xử lý lúc ' . formatDate($record['first_response_at']) . '.'
        : 'Hạn phản hồi: ' . formatDate($record['sla_response_due']) . '.';
    $deadline = in_array($record['status'], ['resolved', 'closed'], true)
        ? 'Bạn có thể đọc kết quả trong Dòng thời gian.'
        : 'Hạn giải quyết: ' . formatDate($record['sla_resolve_due']) . '.';
    $publicReply = $record['last_public_reply']
        ? 'Phản hồi công khai gần nhất: ' . formatDate($record['last_public_reply']) . '.'
        : 'Chưa có phản hồi công khai từ đội hỗ trợ.';
    return ['reply'=>"{$record['code']} · $status\nNgười xử lý: $assignee.\n$response\n$deadline\n$publicReply",
        'action'=>chatLink('ticket', ['id'=>(int)$record['id']])];
}

function chatTicketSummary(int $customerId): array
{
    $counts = sql("SELECT COUNT(*) AS total,
        COALESCE(SUM(status NOT IN ('resolved','closed')),0) AS open_count,
        COALESCE(SUM(status='waiting'),0) AS waiting
        FROM tickets WHERE customer_id=?", [$customerId])->fetch();
    return ['reply'=>"Bạn có {$counts['total']} yêu cầu, trong đó {$counts['open_count']} yêu cầu đang mở và {$counts['waiting']} yêu cầu cần bạn phản hồi.",
        'action'=>chatLink('tickets'), 'mode'=>'ticket'];
}

function chatContainsSecret(string $message): bool
{
    return preg_match('/\b(otp|ma xac minh|mat khau|password|api key) (?:(?:moi|cu|hien tai) )?(?:cua (?:toi|minh|tui|em|anh|chi) )?la (?!gi\b|nhu the nao\b)\w+/', chatFold($message))
        || preg_match('/(?:mật khẩu|mat khau|otp|mã xác minh|password|api key)[^\S\r\n]*(?:(?:mới|moi|cũ|cu|hiện tại|hien tai)\s+)?(?:(?:của|cua)\s+(?:tôi|toi|mình|minh|tui|em|anh|chị|chi)\s*)?(?:(?:là|la)\s*)?[:=]\s*\S+/iu', $message)
        || preg_match('/\b(?:sk-[a-z0-9_-]{12,}|\d{13,19})\b/i', $message);
}

function helpdeskChatReply(string $message, string $previous, int $customerId, string $model): array
{
    $folded = chatFold($message);
    $style = chatStyle($folded);
    if (chatContainsSecret($message)) {
        return ['reply'=>'Đừng gửi mật khẩu, OTP hay khóa API trong chat. Bạn có thể mô tả vấn đề sau khi đã bỏ thông tin nhạy cảm.',
            'action'=>chatLink('profile'), 'mode'=>'guide', 'retain_context'=>false];
    }
    $previous = chatContainsSecret($previous) ? '' : $previous;
    $lookup = preg_match('/\bHD\s*[-–]?\s*(\d{1,9})\b/iu', $message, $code);
    if (!$lookup && preg_match('/\b(no|do|nay|ay)\b/', $folded)
        && preg_match('/\b(cho|phan hoi|xu ly|xong|han|bao lau|trang thai|tien do)\b/', $folded)) {
        $lookup = preg_match('/\bHD\s*[-–]?\s*(\d{1,9})\b/iu', $previous, $code);
    }
    if ($lookup) {
        return chatTicketReply(sprintf('HD-%06d', (int)$code[1]), $customerId, $style) + ['mode'=>'ticket'];
    }
    if (preg_match('/\b((bao nhieu|may) (ticket|yeu cau)|co (ticket|yeu cau) nao)\b/', $folded)) {
        $summary = chatTicketSummary($customerId);
        $summary['reply'] = chatTone($summary['reply'], $style);
        return $summary;
    }
    if (preg_match('/^(cam on|xin chao|chao|hello|hi|alo)( ban| em| anh| chi| nha| nhe| rat nhieu)?$/', $folded)) {
        $reply = str_starts_with($folded, 'cam on')
            ? 'Mình sẵn sàng hỗ trợ thêm nếu bạn cần.'
            : 'Chào bạn! Bạn cần tạo yêu cầu, xem tiến độ hay trao đổi với người xử lý?';
        return ['reply'=>chatTone($reply, $style), 'mode'=>'guide'];
    }
    $knowledge = chatKnowledge();
    $topic = null;
    foreach ($knowledge as $key=>$entry) {
        if (preg_match($entry[0], $folded)) {
            $topic = $key;
            break;
        }
    }
    if ($topic === null && preg_match('/\b(ticket|yeu cau|ho tro|helpdesk|loi|may tinh|may in|in|wi fi|phan mem|mang|thiet bi|tai khoan)\b/', $folded)) {
        $topic = 'general';
    }
    $followUp = $previous !== '' && !chatContainsSecret($previous)
        && preg_match('/\b(thu roi|van vay|van bi|gio sao|thi sao|tiep theo|gi nua|cach khac)\b/', $folded)
        && preg_match('/\b(ticket|yeu cau|loi|thiet bi|may|wi fi|in|mang|phan mem)\b/', chatFold($previous));
    if ($followUp && $topic === null) {
        $topic = 'general';
    }
    if ($topic !== null) {
        $suggested = $topic === 'general'
            ? ['', 'Bạn mô tả ngắn vấn đề, cho biết lỗi xuất hiện khi nào và bạn đã thử cách nào. Nếu đã gửi yêu cầu, cho mình mã HD để xem tiến độ.', 'new']
            : $knowledge[$topic];
        $needsDiagnosis = preg_match('/\b(may tinh|may in|wi fi|phan mem|thiet bi|ket noi|mat mang|giay ket|ket giay)\b/', $folded);
        $useModel = !in_array($topic, ['prepare', 'printer', 'network'], true)
            && ($topic === 'general' || $needsDiagnosis || $followUp);
        $modelInput = $followUp ? 'Tin trước: ' . mb_substr($previous, 0, 220) . "\nTin mới: " . $message : $message;
        $reply = $useModel ? chatModelReply($modelInput, $style, $suggested[1], $model) : null;
        $guidance = chatTone($suggested[1], $style);
        return ['reply'=>$reply === null ? $guidance : $reply . "\n\n" . $guidance, 'action'=>chatLink($suggested[2]),
            'mode'=>$reply !== null ? 'ai' : ($useModel ? 'fallback' : 'guide')];
    }
    return ['reply'=>chatTone('Mình hỗ trợ các vấn đề về gửi và xử lý yêu cầu trên Helpdesk. Bạn nói thêm vấn đề đang gặp, hoặc gửi mã HD nếu đã tạo ticket nhé.', $style),
        'action'=>chatLink('new'), 'mode'=>'guide'];
}

function chatModelReply(string $message, string $style, string $facts, string $model): ?string
{
    if ($model === '' || !preg_match('/^[a-z0-9][a-z0-9_.-]*(?::[a-z0-9_.-]+)?$/i', $model)
        || preg_match('/cloud/i', $model) || !function_exists('curl_init')) {
        return null;
    }
    $tone = match ($style) {
        'anh', 'chị'=>"Use em/$style.",
        'formal'=>'Use formal, courteous Vietnamese.',
        'casual'=>'Use mình/bạn and optionally nhé. Avoid slang.',
        default=>'Use mình/bạn.',
    };
    $instruction = "Helpdesk intake assistant. Output exactly one short Vietnamese question ending with ?. $tone "
        . "Ask about when the issue occurs, error text or how many users are affected. Adapt to what the user already provided. "
        . "No advice, credentials, links or markup. Example: Bạn có thấy mã lỗi nào khi xuất báo cáo không? Helpdesk context: $facts";
    $lock = @fopen(dirname(__DIR__) . '/var/chat-model.lock', 'c');
    if (!$lock) {
        return null;
    }
    try {
        return flock($lock, LOCK_EX | LOCK_NB) ? requestChatModel($message, $model, $instruction) : null;
    } finally {
        fclose($lock);
    }
}

function requestChatModel(string $message, string $model, string $instruction): ?string
{
    $request = curl_init('http://127.0.0.1:11434/api/chat');
    $body = '';
    curl_setopt_array($request, [
        CURLOPT_POST=>true, CURLOPT_CONNECTTIMEOUT=>1, CURLOPT_TIMEOUT=>32,
        CURLOPT_PROXY=>'', CURLOPT_FOLLOWLOCATION=>false,
        CURLOPT_HTTPHEADER=>['Content-Type: application/json'],
        CURLOPT_POSTFIELDS=>json_encode([
            'model'=>$model, 'stream'=>false, 'options'=>['temperature'=>0.15, 'num_ctx'=>1024, 'num_predict'=>52],
            'messages'=>[['role'=>'system', 'content'=>$instruction], ['role'=>'user', 'content'=>mb_substr($message, 0, 650)]],
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        CURLOPT_WRITEFUNCTION=>static function ($handle, string $chunk) use (&$body): int {
            if (strlen($body) + strlen($chunk) > 16384) {
                return 0;
            }
            $body .= $chunk;
            return strlen($chunk);
        },
    ]);
    $result = curl_exec($request);
    $status = curl_getinfo($request, CURLINFO_RESPONSE_CODE);
    curl_close($request);
    if (!$result || $status !== 200) {
        return null;
    }
    $reply = json_decode($body, true)['message']['content'] ?? null;
    return is_string($reply) && preg_match('/^[^.!?\r\n]{7,210}\?$/u', trim($reply))
        && !preg_match('~https?://|<[^>]*>|\b(?:sk-|HD-\d{4,})~i', $reply)
        && !preg_match('/\b(dit me|thang ngu|do ngu|du ma|dm may|thao may|mo vo may|go cai dat|tat bao mat|mat khau|otp|ma xac minh)\b/', chatFold($reply))
        ? trim($reply) : null;
}
