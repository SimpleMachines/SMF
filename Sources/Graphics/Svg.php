<?php

/**
 * Simple Machines Forum (SMF)
 *
 * @package SMF
 * @author Simple Machines https://www.simplemachines.org
 * @copyright 2026 Simple Machines and individual contributors
 * @license https://www.simplemachines.org/about/smf/license.php BSD
 *
 * @version 3.0 Alpha 5-dev
 */

declare(strict_types=1);

namespace SMF\Graphics;

use SMF\ErrorHandler;

/**
 * Handles validation of SVG files.
 */
class Svg
{
	/****************************
	 * Internal static properties
	 ****************************/

	/**
	 * Patterns to test against that contain harmful usage of SVG images.
	 *
	 * @var array
	 */
	private static array $patterns = [
		// Excessive whitespace is uncessary.
		'/\s{100,}/',

		// No external or embedded scripts allowed.
		'/<(\S*:)?script\b/i',
		'/\b(\S:)?href\s*=\s*["\']\s*javascript:/i',

		// No SVG event attributes allowed, since they execute scripts.
		'/\bon\w+\s*=\s*["\']/i',
		'/<(\S*:)?(set|animate(Motion|Transform)?)\b[^>]*\battributeName\s*=\s*(["\'])\s*(on\w+|(\S*:)?href)\\1/i',

		// to attribute is only used by set and andimate tags, which we don't allow
		'/\bto\s*=\s*["\']/i',

		// No XML Events allowed, since they execute scripts.
		'~\bhttp://www\.w3\.org/2001/xml-events\b~i',

		// No data URIs allowed, since they contain arbitrary data.
		'/\b(\S*:)?href\s*=\s*["\']\s*data:/i',

		// No foreignObjects allowed, since they allow embedded HTML.
		'/<(\S*:)?foreignObject\b/i',

		// No custom entities allowed, since they can be used for entity
		// recursion attacks.
		'/<!ENTITY\b/',

		// Embedded external images can't have custom cross-origin rules.
		'/<\b(\S*:)?image\b[^>]*\bcrossorigin\s*=/i',

		// No embedded PHP tags allowed.
		// Harmless if the SVG is just the src of an img element, but very
		// bad if the SVG is embedded inline into the HTML document.
		'/<[?](php|=|\s)/i',
	];

	/***********************
	 * Public static methods
	 ***********************/

	/**
	 * Searches through an SVG image to see if it contains potentially harmful
	 * content.
	 *
	 * @return bool Whether the image appears to be safe.
	 */
	public static function isImageSafe(Image $file): bool
	{
		$fp = fopen($file->source, 'rb');

		if (!$fp) {
			ErrorHandler::fatalLang('attach_timeout');
		}

		$head = fread($fp, 8192);

		if (!self::headerIsSafe($head)) {
			fclose($fp);

			return false;
		}

		rewind($fp);

		$prev_chunk = '';

		while (!feof($fp)) {
			$cur_chunk = fread($fp, 8192);
			$test_chunk = html_entity_decode($prev_chunk . $cur_chunk);

			if (!self::chunkIsSafe($test_chunk)) {
				fclose($fp);

				return false;
			}

			$prev_chunk = $cur_chunk;
		}
		fclose($fp);

		return true;
	}

	/**
	 * Searches through an string to see if it contains potentially harmful
	 * svg content.
	 *
	 * @return bool Whether the image appears to be safe.
	 */
	public static function isContentsSafe(string $contents)
	{
		if (!self::headerIsSafe($contents)) {
			return false;
		}

		return self::chunkIsSafe($contents);
	}

	/**
	 * Sets $Image->width and $Image->height for SVG files.
	 *
	 * See https://www.w3.org/TR/SVG11/coords.html#IntrinsicSizing
	 */
	public static function getDimensions(Image $image): void
	{
		preg_match('/<svg\b[^>]*>/', file_get_contents($image->source, false, null, 0, 480), $matches);

		if (!isset($matches[0])) {
			return;
		}

		$svg = $matches[0];

		// If the SVG has width and height attributes, use those.
		// If attribute is missing, SVG spec says the default is '100%'.
		// If no unit is supplied, spec says unit defaults to px.
		foreach (['width', 'height'] as $dimension) {
			if (preg_match("/\b{$dimension}\s*=\s*([\"'])\s*([\d.]+)([\D\S]*)\s*\1/", $svg, $matches)) {
				$$dimension = $matches[2];
				$unit = !empty($matches[3]) ? $matches[3] : 'px';
			} else {
				$$dimension = 100;
				$unit = '%';
			}

			// Resolve unit.
			switch ($unit) {
				// Already pixels, so do nothing.
				case 'px':
					break;

				// Points.
				case 'pt':
					$$dimension *= 0.75;
					break;

				// Picas.
				case 'pc':
					$$dimension *= 16;
					break;

				// Inches.
				case 'in':
					$$dimension *= 96;
					break;

				// Centimetres.
				case 'cm':
					$$dimension *= 37.8;
					break;

				// Millimetres.
				case 'mm':
					$$dimension *= 3.78;
					break;

				// Font height.
				// Assume browser default of 1em = 1pc.
				case 'em':
					$$dimension *= 16;
					break;

				// Font x-height.
				// Assume half of font height.
				case 'ex':
					$$dimension *= 8;
					break;

				// Font '0' character width.
				// Assume a typical monospace font at 1em = 1pc.
				case 'ch':
					$$dimension *= 9.6;
					break;

				// Percentage.
				// SVG spec says to use viewBox dimensions in this case.
				default:
					unset($$dimension);
					break;
			}
		}

		// Width and/or height is missing or a percentage, so try the viewBox attribute.
		if ((!isset($width) || !isset($height)) && preg_match('/\bviewBox\s*=\s*(["\'])\s*[\d.]+[,\s]+[\d.]+[,\s]+([\d.]+)[,\s]+([\d.]+)\s*\1/', $svg, $matches)) {
			$vb_width = $matches[2];
			$vb_height = $matches[3];

			// No dimensions given, so use viewBox dimensions.
			if (!isset($width) && !isset($height)) {
				$width = $vb_width;
				$height = $vb_height;
			}
			// Width but no height, so calculate height.
			elseif (isset($width)) {
				$height = $width * $vb_height / $vb_width;
			}
			// Height but no width, so calculate width.
			elseif (isset($height)) {
				$width = $height * $vb_width / $vb_height;
			}
		}

		// Viewport undefined, so call it infinite.
		if (!isset($width) && !isset($height)) {
			$width = INF;
			$height = INF;
		}

		$image->width = round((float) $width);
		$image->height = round((float) $height);
	}

	/*************************
	 * Internal static methods
	 *************************/

	private static function headerIsSafe(string|false $head): bool
	{
		// The patterns below match UTF-8 and ASCII bytes. UTF-16 and UTF-32
		// encode ASCII characters with NUL bytes, so the markup would not match.
		if ($head === false || strpos($head, "\0") !== false) {
			return false;
		}

		// XML defaults to UTF-8. Reject a declaration that names another encoding,
		// because the patterns cannot see markup encoded another way.
		if (preg_match('/^(?:\xEF\xBB\xBF)?\s*<\?xml\s[^>]*\bencoding\s*=\s*(["\'])([^"\']+)\1/i', $head, $matches)
			&& !\in_array(trim(strtolower($matches[2])), ['utf-8', 'us-ascii', 'ascii'])) {
			return false;
		}

		// A declaration that does not end in the first chunk could hide its
		// encoding attribute from the check above.
		return ! (preg_match('/^(?:\xEF\xBB\xBF)?\s*<\?xml\s/i', $head) && strpos($head, '?>') === false);
	}

	private static function chunkIsSafe(string|false $chunk): bool
	{
		if ($chunk === false || strpos($chunk, "\0") !== false) {
			return false;
		}

		foreach (self::$patterns as $pattern) {
			if (preg_match($pattern, $chunk)) {
				return false;
			}
		}

		return true;
	}
}
