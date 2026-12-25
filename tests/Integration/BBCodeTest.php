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

namespace SMF\Tests\Integration;

use PHPUnit\Framework\Attributes\DataProvider;
use SMF\Config;
use SMF\Lang;
use SMF\Parser;
use SMF\Tests\TestCase\BBCodeTestCase;
use SMF\Time;
use SMF\Utils;

class BBCodeTest extends BBCodeTestCase
{
	/****************
	 * Public methods
	 ****************/

	/**
	 * Tests that BBC is preparsed and rendered correctly.
	 *
	 * Expected: Parser::sanitize($test) returns $preparsed, and Parser::transform() returns $expected.
	 */
	#[DataProvider('preparseProvider')]
	public function testPreparseBBcode(string $test, string $preparsed, string $expected): void
	{
		$test = Parser::sanitize($test);
		$this->assertSame($preparsed, $test);
		$this->assertSame($expected, Parser::transform($test, Parser::INPUT_BBC));
	}

	/**
	 * Tests automatic linking of URLs and email addresses.
	 *
	 * Expected: Parser::transform($test, Parser::INPUT_BBC) returns $expected.
	 */
	#[DataProvider('autolinkProvider')]
	public function testAutolink(string $test, string $expected): void
	{
		$test = Parser::sanitize($test, false, true);
		$this->assertSame($expected, Parser::transform($test, Parser::INPUT_BBC));
	}

	/**
	 * Tests conversion of HTML to BBCode and plain text.
	 *
	 * Expected: Parser::transform() returns $expected for BBCode and $expected_text for plain text.
	 */
	#[DataProvider('provideHtmlToBBCodeCases')]
	public function testHtmlToBbc(string $test, string $expected, string $expected_text): void
	{
		$this->assertSame($expected, Parser::transform($test, Parser::INPUT_BBC, Parser::OUTPUT_BBC), 'wrong BBC output');
		$this->assertSame($expected_text, Parser::transform($test, Parser::INPUT_BBC, Parser::OUTPUT_TEXT), 'wrong textual output');
	}

	/**
	 * Tests conversion of smileys between text, HTML, and BBCode.
	 *
	 * Expected: The text becomes $html and converts back to $test in both output modes.
	 */
	#[DataProvider('smileyProvider')]
	public function testSmiley(string $test, string $html): void
	{
		$this->assertSame($html, Parser::transform($test, Parser::INPUT_SMILEYS), 'wrong HTML');
		$this->assertSame($test, Parser::transform($html, Parser::INPUT_SMILEYS, Parser::OUTPUT_BBC), 'wrong BBC');
		$this->assertSame($test, Parser::transform($html, Parser::INPUT_SMILEYS, Parser::OUTPUT_TEXT), 'wrong textual output');
	}

	/***********************
	 * Public static methods
	 ***********************/

	public static function preparseProvider(): iterable
	{
		yield [
			'/me likes this',
			'[me=]likes this[/me]',
			'<div class="meaction">* &nbsp;likes this</div>',
		];

		yield [
			'[url=//www.google.com]Google[/url]',
			'[url=&quot;//www.google.com&quot;]Google[/url]',
			'<a href="//www.google.com" class="bbc_link" target="_blank" rel="noopener">Google</a>',
		];

		yield [
			'[font=something]text[/font]',
			'[font=something]text[/font]',
			'<span style="font-family: something;" class="bbc_font">text</span>',
		];

		yield 'legacy color tag' => [
			'[black]text[/black]',
			'[color=black]text[/color]',
			'<span style="color: black;" class="bbc_color">text</span>',
		];

		yield 'multiple legacy color tags' => [
			'[red]one[/red] [blue]two[/blue]',
			'[color=red]one[/color] [color=blue]two[/color]',
			'<span style="color: red;" class="bbc_color">one</span> <span style="color: blue;" class="bbc_color">two</span>',
		];

		yield 'empty quote removed between text' => [
			'left[quote][/quote]right',
			'leftright',
			'leftright',
		];

		yield 'list item closed before parsing' => [
			'some open list[list][li]one[/list]',
			'some open list[list][li]one[/li][/list]',
			'some open list' . "\n" . '<ul class="bbc_list">' . "\n" . '<li>one</li></ul>',
		];
	}

	public static function provideBBCodeCases(): iterable
	{
		$code_html = static function (string $code, ?string $language = null): string {
			return '<div class="codeheader">' . Lang::$txt['code']
				. ($language === null ? '' : ' (' . $language . ')')
				. '</div><pre data-select-txt="' . Lang::$txt['code_select']
				. '" data-shrink-txt="' . Lang::$txt['code_shrink']
				. '" data-expand-txt="' . Lang::$txt['code_expand']
				. '" class="bbc_code"><code>' . $code . '</code></pre>';
		};

		// The YouTube BBC uses the forum's origin in its embed URL.
		$scripturl_parts = parse_url(Config::$scripturl);
		$hosturl = $scripturl_parts['scheme'] . '://' . $scripturl_parts['host'];

		yield [
			'abbr',
			'[abbr=so have obtained random text]short[/abbr]',
			'<abbr title="so have obtained random text">short</abbr>',
		];

		yield [
			'abbr',
			'[abbr=so have obtained random &quot;quoted&quot; text]shor"q"t[/abbr]',
			'<abbr title="so have obtained random &quot;quoted&quot; text">shor"q"t</abbr>',
		];

		yield [
			'anchor',
			'[anchor=blah]destination[/anchor]',
			'<span id="post_blah">destination</span>',
		];

		yield [
			'anchor',
			'[anchor=#blah]destination[/anchor]',
			'<span id="post_#blah">destination</span>',
		];

		yield [
			'b',
			'[b]bold[/b]',
			'<strong>bold</strong>',
		];

		yield [
			'br',
			'First line[br]Second line',
			'First line<br class="bbc_br">Second line',
		];

		yield [
			'center',
			'[center]text[/center]',
			'<div class="centertext">text</div>',
		];

		yield [
			'code',
			'[code]This is some code[/code]',
			$code_html('This is some code'),
		];

		yield [
			'code',
			'[code=unparsed text]This is some code[/code]',
			$code_html('This is some code', 'unparsed text'),
		];

		foreach (['#000', 'red', 'blah', 'rgb(255,0,130)'] as $color) {
			yield [
				'color',
				'[color=' . $color . ']text[/color]',
				'<span style="color: ' . $color . ';" class="bbc_color">text</span>',
			];
		}

		yield [
			'email',
			'[email]anything[/email]',
			'<a href="mailto:anything" class="bbc_email">anything</a>',
		];

		yield [
			'email',
			'[email=anything]some text[/email]',
			'<a href="mailto:anything" class="bbc_email">some text</a>',
		];

		yield [
			'hr',
			'Some[hr]text',
			'Some' . "\n" . '<hr class="bbc_hr">' . "\n" . 'text',
		];

		yield [
			'i',
			'[i]Italic[/i]',
			'<em>Italic</em>',
		];

		yield [
			'img',
			'[img]http://example.com/image.png[/img]',
			'<img src="http://example.com/image.png" alt="" class="bbc_img" loading="lazy">',
		];

		yield [
			'img',
			'[img]example.com/image.png[/img]',
			'<img src="//example.com/image.png" alt="" class="bbc_img" loading="lazy">',
		];

		yield [
			'img',
			'[img width=100]http://example.com/image.png[/img]',
			'<img src="http://example.com/image.png" alt="" width="100" class="bbc_img resized" loading="lazy">',
		];

		yield [
			'img',
			'[img height=100]http://example.com/image.png[/img]',
			'<img src="http://example.com/image.png" alt="" height="100" class="bbc_img resized" loading="lazy">',
		];

		yield [
			'img',
			'[img height=100 width=150]http://example.com/image.png[/img]',
			'<img src="http://example.com/image.png" alt="" width="150" height="100" class="bbc_img resized" loading="lazy">',
		];

		yield [
			'img',
			'[img alt=some text width=150 height=100]http://example.com/image.png[/img]',
			'<img src="http://example.com/image.png" alt="some text" width="150" height="100" class="bbc_img resized" loading="lazy">',
		];

		yield [
			'img',
			'[img width=150 height=100 alt=some text]http://example.com/image.png[/img]',
			'<img src="http://example.com/image.png" alt="some text" width="150" height="100" class="bbc_img resized" loading="lazy">',
		];

		yield [
			'img',
			'[img title=some text alt=some text width=150 height=100]http://example.com/image.png[/img]',
			'<img src="http://example.com/image.png" alt="some text" title="some text" width="150" height="100" class="bbc_img resized" loading="lazy">',
		];

		yield [
			'img',
			'[img width=150 height=100 title=some text alt=some text]http://example.com/image.png[/img]',
			'<img src="http://example.com/image.png" alt="some text" title="some text" width="150" height="100" class="bbc_img resized" loading="lazy">',
		];

		yield [
			'iurl',
			'[iurl=http://www.simplemachines.net/]blah[/iurl]',
			'<a href="http://www.simplemachines.net/" class="bbc_link">blah</a>',
		];

		yield [
			'iurl',
			'[iurl=http://www.simplemachines.net/]blah[/iurl]',
			'<a href="http://www.simplemachines.net/" class="bbc_link">blah</a>',
		];

		yield [
			'iurl',
			'[iurl=#blah]text[/iurl]',
			'<a href="#post_blah" class="bbc_link">text</a>',
		];

		yield [
			'justify',
			'[justify]text[/justify]',
			'<div class="justifytext">text</div>',
		];

		foreach (['ltr', 'rtl'] as $direction) {
			yield [
				$direction,
				'[' . $direction . ']text[/' . $direction . ']',
				'<bdo dir="' . $direction . '">text</bdo>',
			];
		}

		yield [
			'float',
			'[float=left]text[/float]',
			'<div class="bbc_float floatleft">text</div>',
		];

		yield [
			'float',
			'[float=right max=50%]text[/float]',
			'<div class="bbc_float floatright" style="max-width:50%">text</div>',
		];

		yield [
			'html',
			'[html]text[/html]',
			'<div class="bbc_html">text</div>',
		];

		yield [
			'member',
			'[member=1]name[/member]',
			'<a href="' . Config::$scripturl . '?action=profile;u=1" class="mention" data-mention="1">@name</a>',
		];

		yield [
			'youtube',
			'[youtube]abc123[/youtube]',
			'<div class="videocontainer"><div><iframe frameborder="0" src="https://www.youtube.com/embed/abc123?origin=' . $hosturl . '&wmode=opaque&start=0" data-youtube-id="abc123" allowfullscreen loading="lazy"></iframe></div></div>',
		];

		yield [
			'quote',
			'[quote]a[quote]b[quote]c[/quote][/quote][/quote]',
			'<blockquote class="bbc_standard_quote"><cite>Quote</cite>a' . "\n" . '<blockquote class="bbc_alternate_quote"><cite>Quote</cite>b' . "\n" . '<blockquote class="bbc_standard_quote"><cite>Quote</cite>c</blockquote></blockquote></blockquote>',
		];

		yield [
			'left',
			'[left]blah[/left]',
			'<div class="lefttext">blah</div>',
		];

		yield [
			['list', 'li'],
			'[list][li]item[/li][li][list][li]sub item[/li][/list][/li][li]item[/li][/list]',
			'<ul class="bbc_list">' . "\n" . '<li>item</li>' . "\n" . '<li>' . "\n" . '<ul class="bbc_list">' . "\n" . '<li>sub item</li></ul></li>' . "\n" . '<li>item</li></ul>',
		];

		yield [
			['list', 'li'],
			'[list][li]test[/li][/list]',
			'<ul class="bbc_list">' . "\n" . '<li>test</li></ul>',
		];

		yield [
			['list', 'li'],
			'[list type=decimal][li]test[/li][/list]',
			'<ol class="bbc_list" style="list-style-type: decimal;">' . "\n" . '<li>test</li></ol>',
		];

		yield [
			'list',
			'[*]blah[+]blah[o]blah',
			'<ul class="bbc_list"><li type="disc">blah</li><li type="square">blah</li><li type="circle">blah' . "\n" . '</li></ul>',
		];

		yield [
			'me',
			'[me=member name]text[/me]',
			'<div class="meaction">* member name text</div>',
		];

		yield [
			'nobbc',
			'[nobbc][code]this is a code-block in a nobbc[/code][/nobbc]',
			'[code]this is a code-block in a nobbc[/code]',
		];

		yield [
			'pre',
			'[pre]this is a pre-block[/pre]',
			'<pre>this is a pre-block</pre>',
		];

		yield [
			'quote',
			'[quote]This is a quote[/quote]',
			'<blockquote class="bbc_standard_quote"><cite>Quote</cite>This is a quote</blockquote>',
		];

		yield [
			'quote',
			'[quote]This is a quote[quote]of a quote[/quote][/quote]',
			'<blockquote class="bbc_standard_quote"><cite>Quote</cite>This is a quote' . "\n" . '<blockquote class="bbc_alternate_quote"><cite>Quote</cite>of a quote</blockquote></blockquote>',
		];

		yield [
			'quote',
			'[quote author=unquoted author]This is a quote[/quote]',
			'<blockquote class="bbc_standard_quote"><cite>Quote from: unquoted author</cite>This is a quote</blockquote>',
		];

		yield [
			'quote',
			'[quote author=&quot;quoted author&quot;]This is a quote[/quote]',
			'<blockquote class="bbc_standard_quote"><cite>Quote from: quoted author</cite>This is a quote</blockquote>',
		];

		yield [
			'quote',
			'[quote=something]This is a quote[/quote]',
			'<blockquote class="bbc_standard_quote"><cite>Quote from: something</cite>This is a quote</blockquote>',
		];

		foreach ([
			'board=1;topic=123' => '?topic=123',
			'topic=123.msg123#msg123' => '?topic=123.msg123#msg123',
			'threadid=123.msg123#msg123' => '?threadid=123.msg123#msg123',
			'action=profile;u=123' => '?action=profile;u=123',
		] as $link => $url) {
			yield [
				'quote',
				'[quote author=an author link=' . $link . ' date=12345678]This is a quote[/quote]',
				'<blockquote class="bbc_standard_quote"><cite><a href="' . Config::$scripturl . $url . '">Quote from: an author on ' . Time::stringFromUnix(12345678) . '</a></cite>This is a quote</blockquote>',
			];
		}

		yield [
			'quote',
			'[quote="[url="https://www.example.com/"]Example.com[/url]"]The quote[/quote]',
			'<blockquote class="bbc_standard_quote"><cite>Quote from: <a href="https://www.example.com/" class="bbc_link" target="_blank" rel="noopener">Example.com</a></cite>The quote</blockquote>',
		];

		yield [
			'quote',
			'[quote="[url=https://www.example.com/]Example.com[/url]"]The quote[/quote]',
			'<blockquote class="bbc_standard_quote"><cite>Quote from: <a href="https://www.example.com/" class="bbc_link" target="_blank" rel="noopener">Example.com</a></cite>The quote</blockquote>',
		];

		yield [
			'right',
			'[right]blah[/right]',
			'<div class="righttext">blah</div>',
		];

		yield [
			's',
			'[s]blah[/s]',
			'<s>blah</s>',
		];

		foreach ([
			'1' => '0.7em',
			'7' => '3.95em',
			'7px' => '7px',
			'71px' => '71px',
			'7pt' => '7pt',
			'71pt' => '71pt',
			'small' => 'small',
			'smaller' => 'smaller',
			'large' => 'large',
			'larger' => 'larger',
			'x-small' => 'x-small',
			'xx-small' => 'xx-small',
			'x-large' => 'x-large',
			'xx-large' => 'xx-large',
			'medium' => 'medium',
			'0.1em' => '0.1em',
			'9.11em' => '9.11em',
		] as $size => $font_size) {
			yield [
				'size',
				'[size=' . $size . ']blah[/size]',
				'<span style="font-size: ' . $font_size . ';" class="bbc_size">blah</span>',
			];
		}

		yield [
			'sub',
			'[sub]blah[/sub]',
			'<sub>blah</sub>',
		];

		yield [
			'sup',
			'[sup]blah[/sup]',
			'<sup>blah</sup>',
		];

		yield [
			['table', 'tr', 'td'],
			'[table][tr][td][table][tr][td]test[/td][/tr][/table][/td][/tr][/table]',
			'<table class="bbc_table">' . "\n" . '<tr>' . "\n" . '<td>' . "\n" . '<table class="bbc_table">' . "\n" . '<tr>' . "\n" . '<td>test</td></tr></table></td></tr></table>',
		];

		yield [
			'time',
			'[time]12345678[/time]',
			'<time class="bbc_time" datetime="1970-05-23T21:21:18+00:00">May 23, 1970, 09:21 PM</time>',
		];

		yield [
			'u',
			'[u]blah[/u]',
			'<u>blah</u>',
		];

		yield [
			'url',
			'[url=http://www.simplemachines.net/]blah[/url]',
			'<a href="http://www.simplemachines.net/" class="bbc_link" target="_blank" rel="noopener">blah</a>',
		];

		yield [
			'url',
			'[url=http://www.google.co.uk/search?hl=en&q=BA6596F&btnG=Google+Search&meta=]blah[/url]',
			'<a href="http://www.google.co.uk/search?hl=en&q=BA6596F&btnG=Google+Search&meta=" class="bbc_link" target="_blank" rel="noopener">blah</a>',
		];

		yield 'plain text around an inline tag' => [
			'b',
			'before [b]bold[/b] after',
			'before <strong>bold</strong> after',
		];

		yield 'adjacent tags' => [
			['b', 'i'],
			'[b]bold[/b][i]italic[/i]',
			'<strong>bold</strong><em>italic</em>',
		];

		yield 'nested inline tags' => [
			['b', 'i'],
			'[b]bold [i]and italic[/i][/b]',
			'<strong>bold <em>and italic</em></strong>',
		];

		yield 'multiple transitions between text and tags' => [
			['b', 'i'],
			'before [b]bold[/b] between [i]italic[/i] after',
			'before <strong>bold</strong> between <em>italic</em> after',
		];

		yield 'no spaces around tags' => [
			'b',
			'left[b]bold[/b]right',
			'left<strong>bold</strong>right',
		];

		yield 'consecutive instances of the same tag' => [
			'b',
			'[b]first[/b] [b]second[/b] [b]third[/b]',
			'<strong>first</strong> <strong>second</strong> <strong>third</strong>',
		];

		yield 'unclosed inline tag' => [
			'b',
			'[b]unclosed',
			'<strong>unclosed</strong>',
		];

		yield 'nested unclosed inline tags' => [
			['b', 'i'],
			'[b][i]unclosed',
			'<strong><em>unclosed</em></strong>',
		];

		yield 'empty inline tag' => [
			'b',
			'[b][/b]',
			'<strong></strong>',
		];

		yield 'closed tags between plain text' => [
			['hr', 'br'],
			'before[br]middle[hr]after',
			'before<br class="bbc_br">middle' . "\n" . '<hr class="bbc_hr">' . "\n" . 'after',
		];

		yield 'quote adjacent to plain text' => [
			'quote',
			'before[quote]quoted[/quote]after',
			'before' . "\n" . '<blockquote class="bbc_standard_quote"><cite>Quote</cite>quoted</blockquote>after',
		];

		yield 'list followed by plain text' => [
			['list', 'li'],
			'[list][li]one[/li][li]two[/li][/list]after',
			'<ul class="bbc_list">' . "\n" . '<li>one</li>' . "\n" . '<li>two</li></ul>after',
		];

		yield 'image followed by plain text' => [
			'img',
			'[img]http://example.com/image.png[/img]tail',
			'<img src="http://example.com/image.png" alt="" class="bbc_img" loading="lazy">tail',
		];

		yield 'URL tag followed by plain text' => [
			'url',
			'[url=http://www.simplemachines.net/]link[/url]tail',
			'<a href="http://www.simplemachines.net/" class="bbc_link" target="_blank" rel="noopener">link</a>tail',
		];

		yield 'quote parameter stops before nested body tags' => [
			['quote', 'b', 'i'],
			'[quote author=Jane Doe][b]quoted [i]text[/i][/b][/quote]',
			'<blockquote class="bbc_standard_quote"><cite>Quote from: Jane Doe</cite><strong>quoted <em>text</em></strong></blockquote>',
		];

		yield 'quote parameter preserves equals signs' => [
			'quote',
			'[quote author=Jane=Doe]quoted text[/quote]',
			'<blockquote class="bbc_standard_quote"><cite>Quote from: Jane=Doe</cite>quoted text</blockquote>',
		];

		yield 'quoted quote parameter can contain a closing bracket' => [
			'quote',
			'[quote author=&quot;Jane ] Doe&quot;]quoted text[/quote]',
			// FIXME
			// '<blockquote class="bbc_standard_quote"><cite>Quote from: Jane ] Doe</cite>quoted text</blockquote>',
			'<blockquote class="bbc_standard_quote"><cite>Quote from: Jane</cite>Doe&quot;]quoted text</blockquote>',
		];

		yield 'parameterized quote followed by another parameterized quote' => [
			'quote',
			'[quote author=Jane Doe]first[/quote][quote author=John Smith]second[/quote]',
			'<blockquote class="bbc_standard_quote"><cite>Quote from: Jane Doe</cite>first</blockquote>' . "\n" . '<blockquote class="bbc_standard_quote"><cite>Quote from: John Smith</cite>second</blockquote>',
		];

		yield 'parameterized quote followed by a nested quote' => [
			'quote',
			'[quote author=Jane Doe][quote]nested[/quote][/quote]',
			'<blockquote class="bbc_standard_quote"><cite>Quote from: Jane Doe</cite>' . "\n" . '<blockquote class="bbc_alternate_quote"><cite>Quote</cite>nested</blockquote></blockquote>',
		];

		yield 'image parameters preserve equals signs and entities in values' => [
			'img',
			'[img alt=Tom &amp; Jerry = friends title=A photo of friends width=150 height=100]https://example.com/image.png[/img]',
			// FIXME
			// <img src="https://example.com/image.png" alt="Tom &amp; Jerry = friends" title="A photo of friends" width="150" height="100" class="bbc_img resized" loading="lazy">',
			'<img src="https://example.com/image.png" alt="Tom &amp;amp; Jerry = friends" title="A photo of friends" width="150" height="100" class="bbc_img resized" loading="lazy">',
		];

		yield 'adjacent images with independently ordered parameters' => [
			'img',
			'[img width=100 alt=first image]https://example.com/first.png[/img][img height=200 title=second image alt=second]https://example.com/second.png[/img]',
			'<img src="https://example.com/first.png" alt="first image" width="100" class="bbc_img resized" loading="lazy"><img src="https://example.com/second.png" alt="second" title="second image" height="200" class="bbc_img resized" loading="lazy">',
		];

		yield 'list trim=inside, leading/trailing blank lines' => [
			['list', 'li'],
			"[list]\n\n\n[li]one[/li][li]two[/li]\n\n\n[/list]",
			'<ul class="bbc_list">' . "\n" . '<li>one</li>' . "\n" . '<li>two</li></ul>',
		];

		yield 'table trim=inside, blank lines around rows' => [
			['table', 'tr', 'td'],
			"[table]\n\n[tr][td]a[/td][/tr]\n\n[/table]",
			'<table class="bbc_table">' . "\n" . '<tr>' . "\n" . '<td>a</td></tr></table>',
		];

		yield 'li trim=outside, trailing spaces before next li' => [
			['list', 'li'],
			'[list][li]one[/li]   [li]two[/li]   [/list]',
			'<ul class="bbc_list">' . "\n" . '<li>one</li>' . "\n" . '<li>two</li></ul>',
		];

		yield 'td trim=outside, spaces between cells' => [
			['table', 'tr', 'td'],
			'[table][tr][td]a[/td]   [td]b[/td]   [/tr][/table]',
			'<table class="bbc_table">' . "\n" . '<tr>' . "\n" . '<td>a</td>' . "\n" . '<td>b</td></tr></table>',
		];

		yield 'quote trim=both, blank lines inside and padding outside' => [
			'quote',
			"text before   \n\n[quote]\n\ninner\n\n[/quote]\n\n   text after",
			'text before &nbsp; <br><br>' . "\n" . '<blockquote class="bbc_standard_quote"><cite>Quote</cite>inner<br><br></blockquote><br>&nbsp; &nbsp;text after',
		];

		yield 'tr trim=both with multiple td' => [
			['table', 'tr', 'td'],
			"[table]  \n[tr]  \n[td]a[/td][td]b[/td]\n  [/tr]  \n[/table]",
			'<table class="bbc_table">' . "\n" . '<tr>' . "\n" . '<td>a</td>' . "\n" . '<td>b</td></tr></table>',
		];

		yield 'block-level tag followed immediately by newline (br)' => [
			'quote',
			"[quote]one[/quote]\ntwo",
			'<blockquote class="bbc_standard_quote"><cite>Quote</cite>one</blockquote>two',
		];

		yield 'nested block-level with newlines between every tag' => [
			['list', 'li'],
			"[list]\n[li]a[/li]\n[li]b[/li]\n[/list]\n[list]\n[li]c[/li]\n[/list]",
			'<ul class="bbc_list">' . "\n" . '<li>a</li>' . "\n" . '<li>b</li></ul>' . "\n" . '<ul class="bbc_list">' . "\n" . '<li>c</li></ul>',
		];

		yield 'table with no tr at all (implicit close branch)' => [
			['table', 'tr', 'td'],
			'[table]just text, no tr[/table]',
			'<table class="bbc_table">just text, no tr</table>',
		];

		yield 'list with bare text before any li (implicit close branch)' => [
			['list', 'li'],
			'[list]bare text[li]real item[/li][/list]',
			'<ul class="bbc_list">bare text' . "\n" . '<li>real item</li></ul>',
		];

		yield 'table containing a tr containing bare text (td implicit close)' => [
			['table', 'tr', 'td'],
			'[table][tr]bare cell text[/tr][/table]',
			'<table class="bbc_table">' . "\n" . '<tr>bare cell text</tr></table>',
		];

		yield 'orphan td with no surrounding tr/table' => [
			['table', 'tr', 'td'],
			'[td]orphan[/td]',
			'[td]orphan[/td]',
		];

		yield 'orphan li with no surrounding list' => [
			['list', 'li'],
			'[li]orphan[/li]',
			'[li]orphan[/li]',
		];

		yield 'tr with no surrounding table' => [
			['table', 'tr', 'td'],
			'[tr][td]a[/td][/tr]',
			'[tr][td]a[/td][/tr]',
		];

		yield 'close b while i is also open (auto-close i too)' => [
			['b', 'i'],
			'[b]bold [i]bold-italic[/b] trailing',
			'<strong>bold <em>bold-italic</em></strong> trailing',
		];

		yield 'three levels, close outermost first' => [
			['quote', 'size', 'color'],
			'[quote][size=xx-small][color=red]text[/quote]trailing',
			'<blockquote class="bbc_standard_quote"><cite>Quote</cite><span style="font-size: xx-small;" class="bbc_size"><span style="color: red;" class="bbc_color">text</span></span></blockquote>trailing',
		];

		yield 'unmatched closing tag with nothing open' => [
			'b',
			'plain [/b] text with a stray close tag',
			'plain [/b] text with a stray close tag',
		];

		yield 'closing tag for a tag that was never opened, mixed with real ones' => [
			['b', 'i'],
			'[b]real[/foo]bold[/b]',
			'<strong>real[/foo]bold</strong>',
		];

		yield 'quote=NAME with plain name' => [
			'quote',
			'[quote=Alice]hi Alice[/quote]',
			'<blockquote class="bbc_standard_quote"><cite>Quote from: Alice</cite>hi Alice</blockquote>',
		];

		yield 'quote=NAME where the name itself contains nested BBC' => [
			'quote',
			'[quote=Alice [b]the admin[/b]]hi[/quote]',
			'<blockquote class="bbc_standard_quote"><cite>Quote from: Alice [b</cite>the admin[/b]]hi</blockquote>',
		];

		yield 'quote=NAME nested inside another quote=NAME' => [
			'quote',
			'[quote=Outer]before [quote=Inner]nested[/quote] after[/quote]',
			'<blockquote class="bbc_standard_quote"><cite>Quote from: Outer</cite>before ' . "\n" . '<blockquote class="bbc_alternate_quote"><cite>Quote from: Inner</cite>nested</blockquote>after</blockquote>',
		];

		yield 'tabs and mixed whitespace between tags' => [
			['b', 'i'],
			"[b]\t\t[i]  tabs  [/i]\t\t[/b]",
			'<strong>' . Utils::TAB_SUBSTITUTE . Utils::TAB_SUBSTITUTE . '<em> &nbsp;tabs &nbsp;</em>' . Utils::TAB_SUBSTITUTE . Utils::TAB_SUBSTITUTE . '</strong>',
		];

		yield 'tabs before an inline tag, single tab' => [
			['b', 'i'],
			"[b]\t[i]x[/i][/b]",
			'<strong>' . Utils::TAB_SUBSTITUTE . '<em>x</em></strong>',
		];

		yield 'many consecutive blank lines between block tags' => [
			'quote',
			"[quote]a[/quote]\n\n\n\n\n\n[quote]b[/quote]",
			'<blockquote class="bbc_standard_quote"><cite>Quote</cite>a</blockquote><br><br><br><br><br>' . "\n" . '<blockquote class="bbc_standard_quote"><cite>Quote</cite>b</blockquote>',
		];

		yield 'zero-width content between adjacent block tags' => [
			'quote',
			'[quote][/quote][quote]x[/quote]',
			'<blockquote class="bbc_standard_quote"><cite>Quote</cite></blockquote>' . "\n" . '<blockquote class="bbc_standard_quote"><cite>Quote</cite>x</blockquote>',
		];

		yield 'whitespace-only message' => [
			'',
			"   \n\n\t  ",
			'&nbsp; &nbsp;<br><br>' . Utils::TAB_SUBSTITUTE . ' &nbsp;',
		];

		yield 'empty message' => [
			'',
			'',
			'',
		];

		yield 'truncated tag at end of message, no closing bracket' => [
			'',
			'some text [siz',
			'some text [siz',
		];

		yield 'tag with no closing bracket at all' => [
			'size',
			'[size=xx-small no closing bracket here',
			'[size=xx-small no closing bracket here',
		];

		yield 'stray bracket that is not a tag' => [
			'',
			'price was $5 [not a tag] ok',
			'price was $5 [not a tag] ok',
		];
	}

	public static function autolinkProvider(): iterable
	{
		$link = static function (string $href, ?string $text = null): string {
			return '<a href="' . $href . '" class="bbc_link" target="_blank" rel="noopener">' . ($text ?? $href) . '</a>';
		};
		$email = static function (string $href, ?string $text = null): string {
			return '<a href="' . $href . '" class="bbc_email">' . ($text ?? $href) . '</a>';
		};

		foreach ([
			['example.biz', '//example.biz'],
			['www.example.info', '//www.example.info'],
		] as [$test, $href]) {
			yield [$test, $link($href, $test)];
		}

		// These URLs are linked without changing either the href or visible text.
		foreach ([
			'ftp://user:password@ftp.example.com',
			'ftp://ftp.is.co.za/rfc/rfc1808.txt',
			'gopher://spinaltap.micro.umn.edu/00/Weather/California/Los%20Angeles',
			'http://www.math.uio.no/faq/compression-faq/part1.html',
		] as $url) {
			yield [$url, $link($url)];
		}

		yield [
			'mailto:mduerst@ifi.unizh.ch',
			$email('mailto:mduerst@ifi.unizh.ch'),
		];

		foreach ([
			'news:comp.infosystems.www.servers.unix',
			'telnet://melvyl.ucop.edu/',
		] as $url) {
			yield [$url, $link($url)];
		}

		yield [
			'foobar//www.example.com',
			'foobar' . $link('//www.example.com'),
		];

		yield [
			'http://høns.dk',
			$link('http://xn--hns-0na.dk', 'http://høns.dk'),
		];

		yield [
			'http://ar.wikipedia.org/wiki/النطاقات_العربية',
			$link('http://ar.wikipedia.org/wiki/%D8%A7%D9%84%D9%86%D8%B7%D8%A7%D9%82%D8%A7%D8%AA_%D8%A7%D9%84%D8%B9%D8%B1%D8%A8%D9%8A%D8%A9', 'http://ar.wikipedia.org/wiki/النطاقات_العربية'),
		];

		foreach ([
			'http://example.com/foo_(bar_baz)',
			'http://example.com/foo_(bar_baz',
		] as $url) {
			yield [$url, $link($url)];
		}

		yield [
			'(http://example.com/foo_bar_baz)',
			'(' . $link('http://example.com/foo_bar_baz') . ')',
		];

		yield [
			'http://example.com/(bar_(qux)_baz)_(foo)?test=test;foo=bar',
			$link('http://example.com/(bar_(qux)_baz)_(foo)?test=test;foo=bar'),
		];

		yield [
			'example.com/?test=[(foo)]{bar}',
			$link('//example.com/?test=&#91;(foo)&#93;{bar}', 'example.com/?test=[(foo)]{bar}'),
		];

		yield [
			'http://www.example.com/a/test?one=for#{all”',
			$link('http://www.example.com/a/test?one=for#{all', 'http://www.example.com/a/test?one=for#{all') . '”',
		];

		yield [
			'http://www.example.com/a/test?one=for<all>#derp',
			$link('http://www.example.com/a/test?one=for') . '<all>#derp',
		];

		yield [
			'mailto:jsmith@example.com?subject=A%20Test&body=My%20idea%20is%3A%20%0A',
			$email('mailto:jsmith@example.com', 'mailto:jsmith@example.com?subject=A%20Test&body=My%20idea%20is%3A%20%0A'),
		];

		yield [
			'file:///Users/foo/bar.txt',
			$link('file:///Users/foo/bar.txt'),
		];

		yield [
			'http://example.com/',
			$link('http://example.com/'),
		];

		yield [
			'http://example.com//',
			$link('http://example.com/') . '/',
		];

		yield [
			'http://example.com/foo.php?',
			$link('http://example.com/foo.php') . '?',
		];

		foreach ([
			'foo://bar',
			'facetime://+19995551234',
		] as $url) {
			yield [$url, $link($url)];
		}

		yield [
			'Have you been to example.com? It is exemplary!',
			'Have you been to ' . $link('//example.com', 'example.com') . '? It is exemplary!',
		];

		yield [
			'Have you been to example.com?It is exemplary!',
			'Have you been to ' . $link('//example.com', 'example.com') . '?It is exemplary!',
		];

		yield [
			'Have you been to //example.com?It is exemplary!',
			'Have you been to ' . $link('//example.com') . '?It is exemplary!',
		];

		yield [
			'Have you been to http://example?It is exemplary!',
			'Have you been to http://example?It is exemplary!',
		];

		yield [
			'Have you been to http://example.com?It is exemplary!',
			'Have you been to ' . $link('http://example.com') . '?It is exemplary!',
		];

		yield [
			'artial domain name matches. Now http://www.com.urboiuwr/derp.txt in its entirety will fail to match',
			'artial domain name matches. Now http://www.com.urboiuwr/derp.txt in its entirety will fail to match',
		];

		yield [
			'artial domain name matches. Now http://www.com ',
			'artial domain name matches. Now ' . $link('http://www.com') . ' ',
		];

		foreach ([
			'http://123.4.56.78/',
			'https://[2001:db8:85a3:8d3:1319:8a2e:370:7348]:443/foo.html',
			'http://[::1]/foo.html',
		] as $url) {
			yield [$url, $link($url)];
		}

		yield ['//foo.asghetyh', '//foo.asghetyh'];

		yield [
			'//foo.com',
			$link('//foo.com'),
		];

		yield ['qwer:111', 'qwer:111'];

		foreach ([
			'ssh://localhost',
			'ssh://toaster.local',
		] as $url) {
			yield [$url, $link($url)];
		}

		yield ['ssh:111', 'ssh:111'];

		yield ['mailto:mduérst@ifi.unizh.ch', 'mailto:mduérst@ifi.unizh.ch'];

		yield [
			'jsmith@example.com',
			$email('mailto:jsmith@example.com', 'jsmith@example.com'),
		];

		yield [
			'For an example of a valuably variable foo, go to http://www.example.com/index.php?var[foo]=value!',
			'For an example of a valuably variable foo, go to ' . $link('http://www.example.com/index.php?var[foo]=value') . '!',
		];

		yield [
			'Have you been to http://www.example.com/index.php?var[foo]=value?',
			'Have you been to ' . $link('http://www.example.com/index.php?var[foo]=value') . '?',
		];

		yield [
			'In parentheses (http://www.example.com/index.php?var[foo]=value), will this still be autolinked correctly? ',
			'In parentheses (' . $link('http://www.example.com/index.php?var[foo]=value') . '), will this still be autolinked correctly? ',
		];

		yield [
			'What about in brackets [http://www.example.com/index.php?var[foo]=value]?',
			'What about in brackets [' . $link('http://www.example.com/index.php?var[foo]=value') . ']?',
		];

		yield [
			'http://www.google.co.uk/search?hl=en&q=BA6596F&btnG=Google+Search&meta=',
			$link('http://www.google.co.uk/search?hl=en&q=BA6596F&btnG=Google+Search&meta='),
		];

		yield [
			'täst.de',
			$link('//xn--tst-qla.de', 'täst.de'),
		];

		yield 'URL before BBC' => [
			'example.com [b]bold[/b]',
			$link('//example.com', 'example.com') . ' <strong>bold</strong>',
		];

		yield 'URL inside inline BBC' => [
			'See [b]example.com[/b] now',
			'See <strong>' . $link('//example.com', 'example.com') . '</strong> now',
		];

		yield 'URLs on both sides of BBC' => [
			'http://example.com [b]bold[/b] http://example.net',
			$link('http://example.com') . ' <strong>bold</strong> ' . $link('http://example.net'),
		];

		yield 'email before BBC' => [
			'user@example.com [i]contact[/i]',
			$email('mailto:user@example.com', 'user@example.com') . ' <em>contact</em>',
		];

		yield 'explicit URL is not linked twice and following domain is linked' => [
			'[url=http://example.com]http://example.com[/url] example.org',
			$link('http://example.com') . ' ' . $link('//example.org', 'example.org'),
		];
	}

	public static function provideHtmlToBBCodeCases(): iterable
	{
		yield [
			'<hr></hr>a<div><br></div><div><hr></hr></div>',
			"[hr]\na\n\n[hr]",
			'a',
		];

		yield [
			'<table><tr><td align="right">a</td></tr></table>',
			'[table][tr][td][right]a[/right][/td][/tr][/table]',
			'a',
		];

		yield [
			'<table><tr><td align="right">a</tr></table>',
			'[table][tr]a[/tr][/table]',
			'a',
		];

		yield [
			'<img src="Smileys/default/tongue.gif" alt=":P" title="Tongue" class="smiley" border="0">',
			'[img alt=:P]Smileys/default/tongue.gif[/img]',
			'',
		];

		yield [
			'<a href="test.html">test</a>',
			'[url=' . Config::$boardurl . '/test.html]test[/url]',
			'test',
		];

		yield [
			'<ul class="bbc_list"><li>test',
			"[list]\n\t[li]test[/li]\n[/list]",
			'test',
		];

		yield [
			'<ul><li>a<ul><li>b</li></ul></li></ul>',
			"[list]\n\t[li]a[list]\n\t\t[li]b[/li]\n\t[/list][/li]\n[/list]",
			'ab',
		];

		yield [
			'<ul>a<li>b<ul><li>c</li></ul></li></ul>',
			"[list]\n\t[li]a[/li]\n\t[li]b[list]\n\t\t[li]c[/li]\n\t[/list][/li]\n[/list]",
			'abc',
		];

		yield [
			'<ul><li>a</li><ul><li>b</li></ul></ul>',
			"[list]\n\t[li]a[/li]\n\t[li][list]\n\t\t[li]b[/li]\n\t[/list][/li]\n[/list]",
			'ab',
		];

		yield [
			'<ul></li><li>a</li></ul>',
			"[list]\n\t[li]a[/li]\n[/list]",
			'a',
		];

		yield [
			'</ul><ul><li>a</li></ul>',
			"[list]\n\t[li]a[/li]\n[/list]",
			'a',
		];

		yield [
			'<ol><li>a</li></ul>',
			"[list type=decimal]\n\t[li]a[/li]\n[/list]",
			'a',
		];

		yield [
			'<ul type="square"><li>a</li></ul>',
			"[list type=square]\n\t[li]a[/li]\n[/list]",
			'a',
		];

		yield [
			'<ul>a',
			"[list]\n\t[li]a[/li]\n[/list]",
			'a',
		];

		yield [
			'<ul><li><ul>a',
			"[list]\n\t[li][list]\n\t\t[li]a[/li]\n\t[/list][/li]\n[/list]",
			'a',
		];

		yield [
			'a<script>b</script>c',
			'ac',
			'abc',
		];

		yield [
			'a<!-- b<ul>c -->d',
			'ad',
			'ad',
		];

		yield [
			'a<![CDATA[b<ul>c]]>d',
			'ad',
			'ac]]>d',
		];

		yield [
			'a<style>b</style>c',
			'ac',
			'abc',
		];
	}

	public static function smileyProvider(): iterable
	{
		$smiley = '<img src="' . Config::$modSettings['smileys_url'] . '/fugue/smiley.png" alt="&#58;&#41;" title="Smiley" class="smiley">';

		foreach ([
			['abc :) def', 'abc ', ' def'],
			['abc :)', 'abc ', ''],
			[':) def', '', ' def'],
		] as [$test, $prefix, $suffix]) {
			yield [$test, $prefix . $smiley . $suffix];
		}

		yield ['abc:)def', 'abc:)def'];
	}
}
