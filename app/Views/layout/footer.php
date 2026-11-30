</main>
<?php if (!empty($tracks)): ?>
<div class="player-space" aria-hidden="true"></div>
<div class="mini-player" id="tqrPlayer" data-mode="bar">
  <div class="player-main">
    <button class="icon-btn player-btn" id="plPrev" type="button" title="上一首" aria-label="上一首"><?= tqr_icon('skip-back') ?></button>
    <button class="icon-btn player-btn player-play" id="plToggle" type="button" title="播放" aria-label="播放">
      <span class="pl-icon-play"><?= tqr_icon('play') ?></span>
      <span class="pl-icon-pause" hidden><?= tqr_icon('pause') ?></span>
    </button>
    <button class="icon-btn player-btn" id="plNext" type="button" title="下一首" aria-label="下一首"><?= tqr_icon('skip-forward') ?></button>
  </div>
  <div class="player-info">
    <div class="player-title" id="plTitle">未在播放</div>
    <div class="player-artist" id="plArtist">&nbsp;</div>
  </div>
  <div class="player-seek">
    <span class="player-time" id="plCur">0:00</span>
    <input type="range" id="plSeek" min="0" max="1000" value="0" step="1" aria-label="播放进度">
    <span class="player-time" id="plDur">0:00</span>
  </div>
  <div class="player-right">
    <button class="icon-btn" id="plMute" type="button" title="静音" aria-label="静音">
      <span class="pl-icon-vol"><?= tqr_icon('volume-2') ?></span>
      <span class="pl-icon-mute" hidden><?= tqr_icon('volume-x') ?></span>
    </button>
    <input type="range" id="plVol" min="0" max="100" value="80" step="1" aria-label="音量">
    <a class="icon-btn" href="<?= tqr_url('music') ?>" title="歌单" aria-label="歌单"><?= tqr_icon('list-music') ?></a>
  </div>
</div>
<?php endif; ?>
<footer class="footer">
  <div>TechQuickRef · 团队技术速查清单 · PHP + MySQL 驱动</div>
  <div class="footer-links">
    <a href="<?= tqr_url('/') ?>">首页</a>
    <a href="<?= tqr_url('music') ?>">音乐</a>
    <?php if ($isAdmin): ?><a href="<?= tqr_url('admin') ?>">管理后台</a><?php endif; ?>
  </div>
</footer>
<div class="toast" id="toast" hidden></div>
<script>window.CSRF = <?= json_encode($csrfToken, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
<script src="<?= tqr_url('assets/js/highlight.js') ?>?v=<?= (int)@filemtime(ROOTPATH . 'assets/js/highlight.js') ?>"></script>
<script src="<?= tqr_url('assets/js/app.js') ?>?v=<?= (int)@filemtime(ROOTPATH . 'assets/js/app.js') ?>"></script>
<?php if (!empty($tracks)): ?>
<?php
  $brief = [];
  foreach ($tracks as $t) {
      $brief[] = [
          'i' => (int)($t['id'] ?? 0),
          't' => (string)($t['title'] ?? ''),
          'a' => (string)($t['artist'] ?? ''),
          's' => (string)($t['src'] ?? ''),
      ];
  }
  $trackJson = json_encode($brief, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>
<script type="application/json" id="tqrTracks"><?= $trackJson ?></script>
<script src="<?= tqr_url('assets/js/player.js') ?>?v=<?= (int)@filemtime(ROOTPATH . 'assets/js/player.js') ?>"></script>
<?php endif; ?>
</body>
</html>
