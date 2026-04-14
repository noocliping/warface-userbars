<?php

define('BASE_DIR', __DIR__);
define('IMAGE_DIR', BASE_DIR . '/assets/images');
define('FONT_DIR', BASE_DIR . '/assets/fonts');
define('OUTPUT_DIR', BASE_DIR . '/output');

function prompt(string $label): string
{
    echo $label;
    return trim(fgets(STDIN));
}

function hasAssetUrl(?string $value): bool
{
    return $value !== null && $value !== '' && $value !== '0';
}

function loadRemoteImageOrFail(string $url, string $message): Imagick
{
    $blob = @file_get_contents($url);
    if ($blob === false) {
        throw new RuntimeException($message);
    }

    $image = new Imagick();
    $image->readImageBlob($blob);
    return $image;
}

class UserbarGenerator
{
    private Imagick $image;
    private string $fontRegular;
    private string $fontStatic;

    public function __construct()
    {
        if (!extension_loaded('imagick')) {
            throw new RuntimeException('Imagick extension is not installed.');
        }

        if (!is_dir(OUTPUT_DIR)) {
            mkdir(OUTPUT_DIR, 0777, true);
        }

        $this->fontRegular = FONT_DIR . '/regular.ttf';
        $this->fontStatic = FONT_DIR . '/static.ttf';

        $this->image = new Imagick();
        $this->image->newImage(911, 133, new ImagickPixel('transparent'));
        $this->image->setImageFormat('png');
    }

    public function generate(string $nickname, string $clan, int $rank, array $stats, string $badgeUrl, string $markUrl, string $stripeUrl): string
    {
        $this->addBackground();
        $this->addStripe($stripeUrl);
        $this->addBadgeAndMark($badgeUrl, $markUrl);
        $this->addRank($rank);
        $this->addNickname($nickname);
        $this->addClan($clan);
        $this->addLog();
        $this->addStat($stats);
        return $this->saveImage();
    }

    private function addBackground(): void
    {
        $background = new Imagick(IMAGE_DIR . '/background.png');
        $background->scaleImage(900, 133);
        $this->image->compositeImage($background, Imagick::COMPOSITE_OVER, 0, 0);
    }

    private function addStripe(string $stripeUrl): void
    {
        if (!hasAssetUrl($stripeUrl)) {
            return;
        }

        $image = loadRemoteImageOrFail($stripeUrl, 'The specified stripe image could not be loaded.');
        $image->scaleImage(512, 128);
        $this->image->compositeImage($image, Imagick::COMPOSITE_OVER, 60, 3);
    }

    private function addBadgeAndMark(string $badgeUrl, string $markUrl): void
    {
        if (hasAssetUrl($badgeUrl)) {
            $badge = loadRemoteImageOrFail($badgeUrl, 'The specified badge image could not be loaded.');
            $badge->scaleImage(128, 128);
            $this->image->compositeImage($badge, Imagick::COMPOSITE_OVER, 0, 0);
        }

        if (hasAssetUrl($markUrl)) {
            $mark = loadRemoteImageOrFail($markUrl, 'The specified mark image could not be loaded.');
            $mark->scaleImage(128, 128);
            $this->image->compositeImage($mark, Imagick::COMPOSITE_OVER, 0, 0);
        }
    }

    private function addNickname(string $nickname): void
    {
        $draw = new ImagickDraw();
        $draw->setFont($this->fontRegular);
        $draw->setFontSize(28);
        $draw->setFillColor(new ImagickPixel('rgba(90%, 90%, 90%, 1.0)'));
        $this->image->annotateImage($draw, 207, 73, 0, $nickname);
    }

    private function addClan(string $clan): void
    {
        $draw = new ImagickDraw();
        $draw->setFont($this->fontRegular);
        $draw->setFontSize(26);
        $draw->setFillColor(new ImagickPixel('rgba(220, 210, 0, 1.0)'));
        $this->image->annotateImage($draw, 207, 48, 0, $clan);
    }

    private function addStat(array $stats): void
    {
        $draw = new ImagickDraw();
        $draw->setFont($this->fontStatic);
        $draw->setFontSize(10);
        $draw->setFillColor(new ImagickPixel('rgba(220, 210, 0, 1.0)'));
        $y = 41;
        foreach ($stats as $stat) {
            $this->image->annotateImage($draw, 637, $y, 0, (string) $stat);
            $y += 14;
        }
    }

    private function addLog(): void
    {
        $log = new Imagick(IMAGE_DIR . '/ru_log.png');
        $log->scaleImage(28, 52);
        $this->image->compositeImage($log, Imagick::COMPOSITE_OVER, 600, 32);
    }

    private function addRank(int $rank): void
    {
        $sprite = new Imagick(IMAGE_DIR . '/ranks_all.png');
        $sprite->cropImage(32, 32, 0, max(0, ($rank - 1) * 32));
        $sprite->scaleImage(64, 64);
        $this->image->compositeImage($sprite, Imagick::COMPOSITE_OVER, 128, 35);
    }

    private function saveImage(): string
    {
        $id = (string) time();
        $path = OUTPUT_DIR . '/' . $id . '.png';
        $this->image->resizeImage(432, 64, Imagick::FILTER_LANCZOS, 1);
        $this->image->writeImage($path);
        $this->image->destroy();
        return $path;
    }
}

function cleanupOldOutputFiles(int $ttlSeconds = 3600): void
{
    if (!is_dir(OUTPUT_DIR)) {
        return;
    }

    foreach (scandir(OUTPUT_DIR) as $file) {
        if (!preg_match('/^\d+\.png$/', $file)) {
            continue;
        }

        $fullPath = OUTPUT_DIR . '/' . $file;
        if (time() - filemtime($fullPath) > $ttlSeconds) {
            @unlink($fullPath);
        }
    }
}

$nickname = prompt('Nickname: ');
$clan = prompt('Clan: ');
$rank = (int) prompt('Rank: ');
$badge = prompt('Badge URL: ');
$mark = prompt('Mark URL: ');
$stripe = prompt('Stripe URL: ');
$timeSpent = prompt('Hours played: ');
$pvp = prompt('PvP matches: ');
$pve = prompt('PvE matches: ');
$kd = prompt('K/D: ');
$pvpClass = prompt('Favorite PvP class: ');
$pveClass = prompt('Favorite PvE class: ');

$generator = new UserbarGenerator();
$outputPath = $generator->generate(
    $nickname !== '' ? $nickname : 'Nooclip',
    $clan,
    $rank > 0 ? $rank : 100,
    [
        'time' => ($timeSpent !== '' ? $timeSpent : '0') . ' h.',
        'class1' => $pveClass !== '' ? $pveClass : 'N/A',
        'stat1' => $pve !== '' ? $pve : '0',
        'class2' => $pvpClass !== '' ? $pvpClass : 'N/A',
        'stat2' => $pvp !== '' ? $pvp : '0',
        'kd' => $kd !== '' ? $kd : '0',
    ],
    $badge,
    $mark,
    $stripe
);

cleanupOldOutputFiles();
echo $outputPath . PHP_EOL;
