<?php

declare(strict_types=1);

namespace Viewer3DTest\Renderer;

/** Expected markup shared by the three exact renderer snapshots. */
final class ViewerStatus
{
    public const ATTRIBUTES = ' role="status" aria-live="polite" aria-atomic="true" data-viewer-status="loading"'
        . ' data-error-fetch="File unavailable"'
        . ' data-error-fetch-help="Check that you can open the model and its related files."'
        . ' data-error-decode="Could not read the model"'
        . ' data-error-decode-help="Check that the file is complete and matches its format."'
        . ' data-error-unsupported="Unsupported format"'
        . ' data-error-unsupported-help="Export the model in a supported format without extra extensions."'
        . ' data-error-render="Viewer unavailable"'
        . ' data-error-render-help="Reload the page or try a browser with WebGL enabled."'
        . ' data-error-load="Could not load the model"'
        . ' data-error-load-help="Check the format and make sure all related files are accessible."';
}
