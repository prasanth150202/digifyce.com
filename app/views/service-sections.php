<?php
/**
 * Hero and service blocks for /service, rendered on the server so crawlers
 * that don't run JavaScript can read them.
 *
 * Expects $hero (service_hero row or null) and $blocks (active service_blocks rows).
 * Values are echoed unescaped on purpose: admin content may contain HTML.
 */

$jsonList = fn($json) => $json ? (json_decode($json, true) ?: []) : [];
$filled = fn($v) => $v !== null && $v !== '';
$accent = ' style="color:var(--electric-blue);"';

$metricRow = function (array $m) use ($accent, $filled) {
    $label = $m['label'] ?? '';
    $value = $m['value'] ?? '';
    if (array_key_exists('bar_pct', $m)) {
        $color = $m['color'] ?? '';
        $bar = $color === 'green' ? 'bg-green-400' : ($color === 'blue' ? 'bg-[var(--electric-blue)]' : 'bg-white/20');
        $text = $color === 'green' ? 'text-green-400' : ($color === 'blue' ? '' : 'text-white');
        $barStyle = $color === 'blue' ? ' style="background-color:var(--electric-blue);box-shadow:0 0 10px rgba(0,102,255,0.5);"' : '';
        echo '<div class="bg-[var(--navy-black)] p-4 border border-white/5">'
            . '<div class="flex justify-between items-end mb-2">'
            . "<span class=\"text-xs text-white/40\">$label</span>"
            . "<span class=\"text-lg font-bold $text\"" . ($color === 'blue' ? $accent : '') . ">$value</span></div>"
            . "<div class=\"w-full h-1 bg-white/5\"><div class=\"h-full $bar\" style=\"width:{$m['bar_pct']}%\"$barStyle></div></div></div>";
        return;
    }
    $noteColor = $m['note_color'] ?? '';
    $noteClass = $noteColor === 'green' ? 'text-green-400' : ($noteColor === 'blue' ? '' : 'text-white/20');
    echo '<div class="bg-[var(--navy-black)] p-6 border border-white/5">'
        . "<p class=\"text-[10px] uppercase text-white/40 mb-2\">$label</p>"
        . "<p class=\"text-3xl font-bold\">$value</p>";
    if ($filled($m['note'] ?? null)) {
        echo "<p class=\"text-[10px] $noteClass mt-2 font-bold\"" . ($noteColor === 'blue' ? $accent : '') . ">{$m['note']}</p>";
    }
    echo '</div>';
};
?>
<div id="service-hero-container">
<?php if ($hero): ?>
  <section class="pt-40 pb-20 px-6 lg:px-12 border-b border-white/5" style="background-color:var(--navy-black);">
    <div class="max-w-[1600px] mx-auto">
      <div class="flex flex-col lg:flex-row justify-between items-end gap-12">
        <div class="max-w-3xl">
          <span class="font-bold tracking-[0.3em] text-[10px] uppercase mb-6 block" style="color:var(--electric-blue);"><?= $hero['badge'] ?></span>
          <h1 class="text-6xl lg:text-8xl font-bold leading-[0.85] tracking-tighter mb-8"><?= $hero['headline_line1'] ?><br/><?= $hero['headline_line2'] ?></h1>
          <p class="text-white/40 text-xl leading-relaxed max-w-xl"><?= $hero['description'] ?></p>
        </div>
        <div class="flex flex-col gap-4 text-right">
          <div class="p-6 border border-white/5" style="background-color:rgba(255,255,255,0.03);">
            <p class="text-[10px] uppercase tracking-widest text-white/40 mb-2 font-bold"><?= $hero['stat_label'] ?></p>
            <p class="text-5xl font-bold" style="color:var(--electric-blue);"><?= $hero['stat_value'] ?> <span class="text-xs font-normal text-white/20 align-top uppercase"><?= $hero['stat_suffix'] ?></span></p>
          </div>
        </div>
      </div>
    </div>
  </section>
<?php endif; ?>
</div>

<div id="service-blocks-container">
<?php if ($blocks): ?>
  <section class="px-6 lg:px-12 py-24" style="background-color:rgba(255,255,255,0.02);">
    <div class="max-w-[1600px] mx-auto space-y-40">
    <?php foreach ($blocks as $b):
        $left = $jsonList($b['left_metrics_json']);
        $right = $jsonList($b['right_metrics_json']);
        $stats = $jsonList($b['case_study_stats_json']);
        $badges = $b['tech_badges'] ? array_map('trim', explode(',', $b['tech_badges'])) : [];
        $isStatGrid = $left && !array_key_exists('bar_pct', $left[0]);
    ?>
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-start">
        <div class="lg:col-span-4 lg:sticky lg:top-32">
          <div class="flex items-center gap-4 mb-6">
            <span class="section-number text-3xl sm:text-4xl lg:text-5xl font-bold leading-none" style="color:rgba(0,102,255,0.5);text-shadow:0 0 20px rgba(0,102,255,0.4),0 0 40px rgba(0,102,255,0.2);transition:all 0.6s ease;"><?= $b['section_number'] ?></span>
            <h3 class="text-2xl sm:text-3xl lg:text-4xl font-bold tracking-tight"><?= $b['title_line1'] ?><?= $filled($b['title_line2']) ? '<br/>' . $b['title_line2'] : '' ?></h3>
          </div>
          <p class="text-white/50 mb-8 leading-relaxed"><?= $b['description'] ?></p>
          <div class="flex flex-wrap gap-2"><?php foreach ($badges as $badge): ?><span class="metric-badge bg-white/5 text-white/60"><?= $badge ?></span> <?php endforeach; ?></div>
        </div>
        <div class="lg:col-span-8 space-y-12 pl-12 border-l border-white/5">
          <?php if ($isStatGrid): ?>
          <div class="space-y-6">
            <h4 class="text-[11px] uppercase tracking-widest font-bold" style="color:var(--electric-blue);"><?= $b['left_col_heading'] ?></h4>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-6"><?php array_map($metricRow, $left); ?></div>
          </div>
          <?php elseif ($right): ?>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            <?php foreach ([[$b['left_col_heading'], $left], [$b['right_col_heading'], $right]] as [$heading, $rows]): ?>
            <div class="space-y-4">
              <h4 class="text-[11px] uppercase tracking-widest font-bold" style="color:var(--electric-blue);"><?= $heading ?></h4>
              <div class="space-y-4"><?php array_map($metricRow, $rows); ?></div>
            </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
          <div class="p-8 bg-white/[0.02] border border-white/10 relative overflow-hidden group">
            <?php if ($filled($b['case_study_image_url'])): ?><div class="absolute inset-0 grayscale opacity-20 pointer-events-none bg-cover bg-center" style="background-image:url('<?= $b['case_study_image_url'] ?>')"></div><?php endif; ?>
            <div class="relative z-10 flex <?= count($stats) >= 2 ? 'flex-col md:flex-row gap-8 items-start' : 'flex-col md:flex-row gap-8' ?>">
              <div class="flex-1">
                <h5 class="text-xs uppercase tracking-widest font-bold text-white/40 mb-4 flex items-center gap-2">
                  <span class="material-symbols-outlined text-sm"><?= $b['case_study_icon'] ?></span> <?= $b['case_study_section_label'] ?>
                </h5>
                <h4 class="text-2xl font-bold mb-4 italic"><?= $b['case_study_quote'] ?></h4>
                <p class="text-white/60 text-sm leading-relaxed max-w-lg"><?= $b['case_study_body'] ?></p>
              </div>
              <?php if (count($stats) >= 2): ?>
              <div class="flex-shrink-0 grid grid-cols-<?= min(count($stats), 3) ?> gap-4">
                <?php foreach ($stats as $s): $c = $s['color'] ?? ''; ?>
                <div class="text-center"><p class="text-2xl font-bold <?= $c === 'green' ? 'text-green-400' : '' ?>"<?= $c === 'blue' ? $accent : '' ?>><?= $s['value'] ?? '' ?></p><p class="text-[9px] uppercase tracking-tighter text-white/40"><?= $s['label'] ?? '' ?></p></div>
                <?php endforeach; ?>
              </div>
              <?php elseif ($stats): $s = $stats[0]; ?>
              <div class="flex items-center">
                <div class="p-4 border" style="background-color:rgba(0,102,255,0.1);border-color:rgba(0,102,255,0.2);">
                  <p class="text-[10px] uppercase font-bold mb-1" style="color:var(--electric-blue);"><?= $s['label'] ?? '' ?></p>
                  <p class="text-3xl font-bold"<?= ($s['color'] ?? '') === 'blue' ? $accent : '' ?>><?= $s['value'] ?? '' ?></p>
                </div>
              </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
    </div>
  </section>
<?php endif; ?>
</div>
