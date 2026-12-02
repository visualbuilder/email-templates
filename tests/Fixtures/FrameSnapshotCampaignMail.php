<?php

namespace Visualbuilder\EmailTemplates\Tests\Fixtures;

/** Like a campaign mailable: carries a public unsubscribe URL. */
class FrameSnapshotCampaignMail extends FrameSnapshotMail
{
    public string $unsubscribeUrl = 'https://example.com/unsubscribe/abc123';
}
