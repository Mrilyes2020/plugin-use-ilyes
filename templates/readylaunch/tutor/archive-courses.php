<?php
/**
 * ReadyLaunch Archive Courses Loop Item Template for Tutor LMS.
 *
 * This template can be overridden by copying it to yourtheme/use-ilyes/readylaunch/tutor/archive-courses.php.
 *
 * @package UseIlyes\Templates\ReadyLaunch
 * @since   1.4.0
 */

declare(strict_types=1);

use UseIlyes\ReadyLaunch\TemplateRouter;

defined('ABSPATH') || exit;

// تضمين كارت الدورة الفردي داخل الحلقة
$card_part = TemplateRouter::locate('parts/course-card.php');
if (file_exists($card_part)) {
	include $card_part;
}
