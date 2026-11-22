<?php

namespace Isapp\SeoMcp\Page\Data;

enum PageStatus: string
{
    case Published = 'published';
    case Scheduled = 'scheduled';
    case Expired = 'expired';
    case Draft = 'draft';
}
