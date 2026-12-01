<?php
$chatHasModel = trim((string)$config['chat_model']) !== '';
?>
<button class="chat-launch" type="button" popovertarget="helpdesk-chat" aria-haspopup="dialog" aria-label="Mở Trợ lý Helpdesk" hidden>
  <span class="chat-orb" aria-hidden="true"><span class="chat-orb-face"></span></span>
  <span>Trợ lý Helpdesk</span>
</button>
<section class="chat-panel" id="helpdesk-chat" popover="auto" role="dialog" aria-labelledby="chat-title" data-model="<?= $chatHasModel ? 'enabled' : 'guide' ?>">
  <div class="chat-layout">
    <header class="chat-stage">
      <button class="chat-icon-button chat-close" type="button" popovertarget="helpdesk-chat" popovertargetaction="hide" aria-label="Đóng trợ lý"><?= uiIcon('cancel') ?></button>
      <div class="chat-figure" aria-hidden="true">
        <span class="chat-stars"></span>
        <span class="chat-ring"></span><span class="chat-ring"></span>
        <span class="chat-orb"><span class="chat-orb-face"></span></span>
      </div>
      <h2 id="chat-title">Trợ lý Helpdesk</h2>
      <p class="chat-stage-status" data-chat-stage role="status"><?= $chatHasModel ? 'Tư vấn bằng AI cục bộ' : 'Tra cứu và hướng dẫn' ?></p>
    </header>
    <div class="chat-scroll">
      <div class="chat-messages" role="log" aria-label="Cuộc trò chuyện" aria-live="polite" aria-relevant="additions">
        <p class="chat-message chat-answer">Chào bạn! Mình có thể hướng dẫn tạo yêu cầu, kiểm tra tiến độ theo mã HD hoặc chỉ bạn cách trao đổi với nhân viên hỗ trợ.</p>
      </div>
      <div class="chat-prompts" aria-label="Câu hỏi gợi ý">
        <button type="button" data-question="Mình tạo yêu cầu thế nào?">Tạo yêu cầu</button>
        <button type="button" data-question="Mình xem tiến độ yêu cầu ở đâu?">Xem tiến độ</button>
        <button type="button" data-question="Mình nhắn cho nhân viên hỗ trợ thế nào?">Nhắn với nhân viên</button>
      </div>
    </div>
    <div class="chat-compose">
      <div class="chat-voice-notice" hidden>
        <p>Trình duyệt có thể gửi âm thanh tới dịch vụ nhận dạng giọng nói. Bạn có thể sửa phần văn bản trước khi gửi.</p>
        <button class="chat-text-button" type="button" data-voice-start>Bắt đầu nghe</button>
        <button class="chat-text-button" type="button" data-voice-cancel>Hủy</button>
      </div>
      <p class="chat-feedback" role="status" hidden></p>
      <form class="chat-form" action="<?= h(url('assistant')) ?>" method="post">
        <?= csrfField() ?>
        <textarea name="message" rows="1" maxlength="1000" aria-label="Tin nhắn cho trợ lý" placeholder="Nhập câu hỏi hoặc mã HD…" required></textarea>
        <button class="chat-icon-button chat-mic" type="button" aria-label="Nhập bằng giọng nói" aria-pressed="false" title="Nhập bằng giọng nói" hidden><?= uiIcon('mic') ?></button>
        <button class="chat-icon-button chat-send" type="submit" aria-label="Gửi tin nhắn" title="Gửi tin nhắn"><?= uiIcon('send') ?></button>
      </form>
      <p class="chat-privacy">Tránh gửi mật khẩu hoặc mã xác minh.</p>
      <template id="chat-sound-icon"><?= uiIcon('sound') ?></template>
    </div>
  </div>
</section>
