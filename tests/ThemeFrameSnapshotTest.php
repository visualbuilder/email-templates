<?php

use Visualbuilder\EmailTemplates\Models\EmailTemplate;
use Visualbuilder\EmailTemplates\Tests\Fixtures\FrameSnapshotCampaignMail;
use Visualbuilder\EmailTemplates\Tests\Fixtures\FrameSnapshotMail;
use Visualbuilder\EmailTemplates\Tests\Models\User;

beforeEach(function () {
    $this->makeTheme();
    $this->user = User::factory()->create(['name' => 'Grace Hopper']);
});

function themeFrameTemplate(?array $layout): EmailTemplate
{
    return EmailTemplate::factory()->create([
        'key' => 'frame-snapshot',
        // The factory fills these with random text, and the snapshot must not change between runs.
        'name' => 'Frame snapshot',
        'subject' => 'Snapshot subject',
        'preheader' => 'Snapshot preheader',
        'from' => ['email' => 'sender@example.com', 'name' => 'Snapshot Sender'],
        'title' => 'Hello there',
        'content' => '<p>Classic body for ##user.name##</p>',
        'layout' => $layout,
    ]);
}

/**
 * Compares the HTML with the stored snapshot. The snapshots were recorded before the theme frame
 * existed, so a theme without header and footer lists must keep producing them byte for byte.
 * Run with UPDATE_FRAME_SNAPSHOTS=1 to record them again.
 */
function themeFrameSnapshot(string $name, string $html): void
{
    $path = __DIR__.'/Fixtures/Snapshots/'.$name.'.html';

    // Both footers print date('Y'), which test time does not change.
    $html = preg_replace('/&copy; \d{4}/', '&copy; YEAR', $html);

    if (getenv('UPDATE_FRAME_SNAPSHOTS') === '1') {
        file_put_contents($path, $html);
    }

    expect($html)->toBe(file_get_contents($path));
}

function themeFrameSnapshotLayout(): array
{
    return ['u1' => ['type' => 'rich_text', 'data' => ['content' => '<p>Snapshot block for ##user.name##</p>']]];
}

it('renders a classic template with a theme without layouts byte for byte as before', function () {
    themeFrameTemplate(null);

    themeFrameSnapshot('classic', (new FrameSnapshotMail($this->user))->render());
});

it('renders a block template with a theme without layouts byte for byte as before', function () {
    themeFrameTemplate(themeFrameSnapshotLayout());

    themeFrameSnapshot('layout', (new FrameSnapshotMail($this->user))->render());
});

it('renders a campaign block template with a theme without layouts byte for byte as before', function () {
    themeFrameTemplate(themeFrameSnapshotLayout());

    themeFrameSnapshot('layout-campaign', (new FrameSnapshotCampaignMail($this->user))->render());
});
