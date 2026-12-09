<?php
/**
 * First screen.
 *
 * @var array $site
 * @var array $copy
 */
if (!defined('ABSPATH')) {
    exit;
}

$hero_style = '';
if (!empty($site['heroImage'])) {
    $hero_style = " style=\"--pt-hero-image: url('" . esc_url($site['heroImage']) . "')\"";
}
?>
<section<?= $hero_style ?> class="hero-bg relative overflow-hidden pb-32 pt-28 sm:pb-36 sm:pt-32 lg:pb-44 lg:pt-40">
  <div class="hero-grid pointer-events-none absolute inset-0"></div>
  <div class="hero-routes pointer-events-none absolute inset-0" aria-hidden="true">
    <svg class="h-full w-full" viewBox="0 0 1600 900" preserveAspectRatio="xMidYMid slice" fill="none">
      <defs>
        <linearGradient id="hr-line" x1="0" y1="0" x2="1" y2="0">
          <stop offset="0" stop-color="#D93B31" stop-opacity="0" />
          <stop offset=".3" stop-color="#F0715F" stop-opacity=".65" />
          <stop offset="1" stop-color="#E8564A" stop-opacity="1" />
        </linearGradient>
        <radialGradient id="hr-glow" cx=".5" cy=".5" r=".5">
          <stop offset="0" stop-color="#E8564A" stop-opacity=".45" />
          <stop offset=".55" stop-color="#E8564A" stop-opacity=".13" />
          <stop offset="1" stop-color="#E8564A" stop-opacity="0" />
        </radialGradient>
      </defs>

      <path class="route-dash-3" d="M-60 396C214 378 386 238 608 240C830 242 908 366 1092 346C1276 326 1338 158 1530 138C1612 130 1672 128 1752 108c80 -20 110 -115 220 -125s150 125 260 105" stroke="url(#hr-line)" stroke-width="1.2" stroke-linecap="round" opacity=".42" />
      <path class="route-dash" d="M-80 726C172 722 302 566 502 546C702 526 794 648 964 622C1134 596 1198 438 1360 380C1472 340 1562 330 1692 298c130 -32 200 -155 362 -175s292 102 462 76" stroke="url(#hr-line)" stroke-width="2.4" stroke-linecap="round" />
      <path class="route-dash-2" d="M-140 900C152 892 334 806 528 806C746 806 858 704 1044 704C1230 704 1308 562 1510 520C1602 501 1672 498 1752 480c80 -18 145 -65 250 -65s180 -102 366 -102" stroke="url(#hr-line)" stroke-width="1.5" stroke-linecap="round" opacity=".6" />

      <g opacity=".9">
        <circle cx="964" cy="622" r="12" stroke="#E8564A" stroke-opacity=".38" />
        <circle cx="964" cy="622" r="4.5" fill="#E8564A" />
        <circle cx="1044" cy="704" r="3.6" fill="#E8564A" opacity=".8" />
        <circle cx="1092" cy="346" r="3.6" fill="#E8564A" opacity=".7" />
        <circle cx="502" cy="546" r="3" fill="#E8564A" opacity=".5" />
      </g>

      <g>
        <circle cx="1360" cy="380" r="96" fill="url(#hr-glow)" />
        <circle class="pin-pulse" cx="1360" cy="380" r="17" stroke="#E8564A" stroke-width="1.4" stroke-opacity=".65" />
        <circle cx="1360" cy="380" r="15" stroke="#E8564A" stroke-opacity=".3" />
        <circle cx="1360" cy="380" r="7.5" fill="#E8564A" />
        <circle cx="1360" cy="380" r="2.8" fill="#0B1422" />
      </g>

      <g class="route-comet">
        <circle r="3.6" fill="#FFE3DC"><animateMotion dur="17s" repeatCount="indefinite" path="M-80 726C172 722 302 566 502 546C702 526 794 648 964 622C1134 596 1198 438 1360 380C1472 340 1562 330 1692 298c130 -32 200 -155 362 -175s292 102 462 76" /></circle>
        <circle cy="0" r="9" fill="#E8564A" opacity=".3"><animateMotion dur="17s" repeatCount="indefinite" path="M-80 726C172 722 302 566 502 546C702 526 794 648 964 622C1134 596 1198 438 1360 380C1472 340 1562 330 1692 298c130 -32 200 -155 362 -175s292 102 462 76" /></circle>
        <circle r="2.8" fill="#F7ADA2" opacity=".85"><animateMotion dur="29s" begin="4s" repeatCount="indefinite" path="M-140 900C152 892 334 806 528 806C746 806 858 704 1044 704C1230 704 1308 562 1510 520C1602 501 1672 498 1752 480c80 -18 145 -65 250 -65s180 -102 366 -102" /></circle>
        <circle r="2.4" fill="#F7ADA2" opacity=".7"><animateMotion dur="44s" begin="9s" repeatCount="indefinite" path="M-60 396C214 378 386 238 608 240C830 242 908 366 1092 346C1276 326 1338 158 1530 138C1612 130 1672 128 1752 108c80 -20 110 -115 220 -125s150 125 260 105" /></circle>
      </g>
    </svg>
  </div>

  <div class="container-x relative">
    <div class="max-w-3xl rise">
      <p class="eyebrow-light">
        <span class="h-px w-7 bg-accent"></span>
        <span><?= esc_html(pt_copy($copy, 'hero_eyebrow', 'Трансферы по Крыму и Югу России')) ?></span>
      </p>
      <h1 class="mt-5 text-[38px] font-extrabold leading-[1.05] tracking-[-0.02em] text-white sm:text-5xl lg:text-[64px]">
        <span><?= esc_html(pt_copy($copy, 'hero_title', 'Трансфер, который')) ?></span><br />
        <span class="relative inline-block">
          <span class="text-accent"><span><?= esc_html(pt_copy($copy, 'hero_accent', 'просто')) ?></span></span>
          <svg class="absolute -bottom-2 left-0 h-3 w-full text-accent/70" viewBox="0 0 200 12" fill="none" aria-hidden="true">
            <path d="M3 8c40-5 90-6 194-3" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
          </svg>
        </span>
        <span><?= esc_html(pt_copy($copy, 'hero_ending', 'заказать')) ?></span>
      </h1>
      <p class="mt-6 max-w-xl text-[15px] leading-relaxed text-white/60 sm:text-base"><span><?= esc_html(pt_copy($copy, 'hero_description', 'От аэропорта до двери отеля — без переплат и сюрпризов. Укажите маршрут, выберите автомобиль и узнайте точную цену за минуту.')) ?></span></p>
      <ul class="mt-8 flex flex-wrap gap-x-6 gap-y-3 text-[13px] font-semibold text-white/70">
        <?php foreach (['hero_benefit_1', 'hero_benefit_2', 'hero_benefit_3', 'hero_benefit_4'] as $key): ?>
          <li class="flex items-center gap-2">
            <?= pt_icon('check', 'icon h-4 w-4 text-accent') ?>
            <span><?= esc_html(pt_copy($copy, $key)) ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</section>
