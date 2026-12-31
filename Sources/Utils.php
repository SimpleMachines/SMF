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

namespace SMF;

use SMF\Db\DatabaseApi as Db;
use SMF\Debug\DebugUtils;

/**
 * Holds some widely used stuff, like $context and $smcFunc.
 */
class Utils
{
	use BackwardCompatibility;

	/*****************
	 * Class constants
	 *****************/

	/**
	 * Regular expression to match all named HTML entities and numeric entities.
	 */
	public const ENT_LIST = '&(?' . '>A(?' . '>acute|breve|grave|tilde|Elig|lpha' .
		'|macr|ring|scr|uml|fr|nd|c(?' . '>irc|y)|o(?' . '>gon|pf))|B(?' . '>rev' .
		'e|arv|opf|scr|cy|fr|e(?' . '>cause|ta))|C(?' . '>ircle(?' . '>Times|Plu' .
		's|Dot)|ross|Hcy|dot|scr|fr|hi|up(?' . '>Cap|)|a(?' . '>cute|p(?' . '>it' .
		'alDifferentialD|))|c(?' . '>onint|aron|edil|irc)|e(?' . '>nterDot|dilla' .
		')|o(?' . '>product|lon(?' . '>e|)|n(?' . '>tourIntegral|gruent)))|D(?' .
		'>Dotrahd|elta|Jcy|Scy|Zcy|fr|a(?' . '>gger|shv|rr)|c(?' . '>aron|y)|i(?' .
		'>fferentialD|acritical(?' . '>DoubleAcute|Acute|Tilde))|o(?' . '>tDot|u' .
		'ble(?' . '>ContourIntegral|RightTee|UpArrow|Dot|L(?' . '>ongRightArrow|' .
		'eftArrow))|pf|wn(?' . '>Arrow(?' . '>UpArrow|Bar)|Breve|Right(?' . '>Te' .
		'eVector|VectorBar)|arrow|Left(?' . '>RightVector|TeeVector|VectorBar)|T' .
		'ee(?' . '>Arrow|)))|s(?' . '>trok|cr))|E(?' . '>psilon|acute|grave|xist' .
		's|qual|dot|sim|uml|NG|TH|fr|ta|c(?' . '>aron|irc|y)|m(?' . '>acr|pty(?' .
		'>VerySmallSquare|SmallSquare))|o(?' . '>gon|pf))|F(?' . '>illedSmallSqu' .
		'are|cy|fr|o(?' . '>uriertrf|pf))|G(?' . '>reater(?' . '>Greater|Tilde)|' .
		'breve|amma(?' . '>d|)|Jcy|dot|opf|scr|fr|c(?' . '>edil|irc|y)|g)|H(?' .
		'>ilbertSpace|umpEqual|ARDcy|strok|circ|fr|a(?' . '>cek|t)|o(?' . '>rizo' .
		'ntalLine|pf))|I(?' . '>acute|grave|tilde|Jlig|Ecy|Ocy|dot|fr|c(?' . '>i' .
		'rc|y)|m(?' . '>plies|a(?' . '>ginaryI|cr))|n(?' . '>visibleTimes|t(?' .
		'>egral|))|o(?' . '>gon|pf|ta)|u(?' . '>kcy|ml))|J(?' . '>ukcy|opf|fr|c(' .
		'?' . '>irc|y)|s(?' . '>ercy|cr))|K(?' . '>appa|Hcy|Jcy|opf|scr|fr|c(?' .
		'>edil|y))|L(?' . '>midot|Jcy|fr|a(?' . '>cute|mbda|ng|rr)|c(?' . '>aron' .
		'|edil|y)|e(?' . '>ft(?' . '>RightVector|VectorBar|ArrowBar|Floor|Do(?' .
		'>ubleBracket|wn(?' . '>TeeVector|VectorBar))|Up(?' . '>DownVector|TeeVe' .
		'ctor|VectorBar)|T(?' . '>riangle(?' . '>Equal|Bar)|ee(?' . '>Vector|Arr' .
		'ow)))|ss(?' . '>Tilde|Less))|l|o(?' . '>werRightArrow|ng(?' . '>LeftRig' .
		'htArrow|RightArrow)|pf)|s(?' . '>trok|h))|M(?' . '>inusPlus|opf|ap|cy|f' .
		'r|e(?' . '>diumSpace|llintrf)|u)|N(?' . '>ewLine|acute|tilde|Jcy|scr|fr' .
		'|c(?' . '>aron|edil|y)|o(?' . '>Break|t(?' . '>RightTriangle(?' . '>Equ' .
		'al|Bar)|Precedes(?' . '>SlantEqual|Equal)|Greater(?' . '>FullEqual|Grea' .
		'ter|Less)|Nested(?' . '>GreaterGreater|LessLess)|Equal|Tilde|Le(?' . '>' .
		'ftTriangleBar|ss(?' . '>Equal|))|C(?' . '>ongruent|upCap)|S(?' . '>quar' .
		'eSu(?' . '>perset(?' . '>Equal|)|bset(?' . '>Equal|))|u(?' . '>persetEq' .
		'ual|bsetEqual|cceeds(?' . '>SlantEqual|Equal|Tilde|)))|))|u)|O(?' . '>p' .
		'enCurly(?' . '>DoubleQuote|Quote)|acute|dblac|grave|Elig|opf|uml|ver(?' .
		'>Parenthesis|Brac(?' . '>ket|e))|fr|ti(?' . '>lde|mes)|c(?' . '>irc|y)|' .
		'm(?' . '>icron|acr|ega)|r|s(?' . '>lash|cr))|P(?' . '>cy|fr|hi|i|r(?' .
		'>ecedesSlantEqual|ime|)|s(?' . '>cr|i))|Q(?' . '>scr|fr)|R(?' . '>uleDe' .
		'layed|everse(?' . '>UpEquilibrium|Element)|ight(?' . '>VectorBar|Ceilin' .
		'g|Floor|Do(?' . '>ubleBracket|wn(?' . '>TeeVector|Vector(?' . '>Bar|)))' .
		'|Up(?' . '>DownVector|TeeVector|Vector(?' . '>Bar|))|A(?' . '>ngleBrack' .
		'et|rrowBar)|T(?' . '>eeVector|riangle(?' . '>Equal|Bar)))|fr|ho|a(?' .
		'>cute|rrtl|ng)|c(?' . '>aron|edil|y)|o(?' . '>undImplies|pf))|S(?' . '>' .
		'OFTcy|acute|igma|opf|scr|tar|fr|H(?' . '>CHcy|cy)|c(?' . '>aron|edil|ir' .
		'c|y|)|q(?' . '>uare(?' . '>Su(?' . '>persetEqual|bsetEqual)|)|rt)|u(?' .
		'>cceeds(?' . '>Equal|Tilde)|pset|b(?' . '>setEqual|)))|T(?' . '>ildeFul' .
		'lEqual|ripleDot|HORN|opf|fr|S(?' . '>Hcy|cy)|a(?' . '>b|u)|c(?' . '>aro' .
		'n|edil|y)|h(?' . '>eta|i(?' . '>ckSpace|nSpace))|s(?' . '>trok|cr))|U(?' .
		'>dblac|grave|tilde|macr|ring|scr|uml|br(?' . '>eve|cy)|fr|a(?' . '>cute' .
		'|rr(?' . '>ocir|))|c(?' . '>irc|y)|n(?' . '>ionPlus|der(?' . '>Parenthe' .
		'sis|Brace))|o(?' . '>gon|pf)|p(?' . '>perRightArrow|DownArrow|downarrow' .
		'|ArrowBar|TeeArrow|silon))|V(?' . '>vdash|Dash|dash(?' . '>l|)|bar|opf|' .
		'scr|cy|er(?' . '>ticalSeparator|bar)|fr)|W(?' . '>circ|opf|scr|fr)|X(?' .
		'>opf|scr|fr|i)|Y(?' . '>acute|Acy|Icy|Ucy|opf|scr|uml|fr|c(?' . '>irc|y' .
		'))|Z(?' . '>acute|Hcy|dot|opf|scr|fr|c(?' . '>aron|y)|e(?' . '>roWidthS' .
		'pace|ta))|a(?' . '>acute|breve|grave|tilde|elig|ring|uml|c(?' . '>irc|E' .
		'|d|y|)|f(?' . '>r|)|l(?' . '>eph|pha)|m(?' . '>a(?' . '>cr|lg)|p)|n(?' .
		'>d(?' . '>slope|and|d|v|)|g(?' . '>zarr|msd(?' . '>a(?' . '>a|b|c|d|e|f' .
		'|g|h)|)|sph|le|rt(?' . '>vb(?' . '>d|)|)|e))|o(?' . '>gon|pf)|p(?' . '>' .
		'acir|prox|id|os|E|e)|s(?' . '>cr|t)|w(?' . '>conint|int))|b(?' . '>karo' .
		'w|rvbar|dquo|Not|brk(?' . '>tbrk|)|fr|ig(?' . '>triangle(?' . '>down|up' .
		')|sqcup|uplus|c(?' . '>irc|ap|up)|o(?' . '>times|plus))|a(?' . '>ck(?' .
		'>epsilon|prime|simeq)|r(?' . '>vee|wed))|c(?' . '>ong|y)|e(?' . '>mptyv' .
		'|t(?' . '>ween|a|h))|l(?' . '>ock|a(?' . '>cktriangle(?' . '>right|down' .
		'|left|)|nk)|k(?' . '>34|1(?' . '>2|4)))|n(?' . '>ot|e(?' . '>quiv|))|o(' .
		'?' . '>wtie|pf|x(?' . '>minus|plus|box|D(?' . '>L|R|l|r)|H(?' . '>D|U|d' .
		'|u|)|U(?' . '>L|R|l|r)|V(?' . '>H|L|R|h|l|r|)|d(?' . '>L|R|l|r)|h(?' .
		'>D|U|d|u)|u(?' . '>L|R|l|r)|v(?' . '>H|L|R|h|l|r|)))|s(?' . '>emi|cr|im' .
		'|ol(?' . '>hsub|b|))|u(?' . '>ll|mp(?' . '>E|)))|c(?' . '>ylcty|lubs|td' .
		'ot|dot|fr|ir(?' . '>fnint|scir|mid|E|c(?' . '>eq|)|)|a(?' . '>cute|ret|' .
		'p(?' . '>brcup|and|dot|c(?' . '>ap|up)|s|))|c(?' . '>edil|irc|ups(?' .
		'>sm|)|a(?' . '>ron|ps))|e(?' . '>mptyv|nt)|h(?' . '>eck|cy|i)|o(?' . '>' .
		'ngdot|lon(?' . '>eq|)|m(?' . '>ma(?' . '>t|)|p(?' . '>lexes|fn|))|p(?' .
		'>f|y(?' . '>sr|)))|r(?' . '>arr|oss)|s(?' . '>cr|u(?' . '>b(?' . '>e|)|' .
		'p(?' . '>e|)))|u(?' . '>larrp|darr(?' . '>l|r)|esc|p(?' . '>brcap|dot|o' .
		'r|c(?' . '>ap|up)|s|)|r(?' . '>vearrowleft|arr(?' . '>m|)|ren|ly(?' .
		'>eqprec|wedge|vee)))|w(?' . '>conint|int))|d(?' . '>bkarow|dotseq|wangl' .
		'e|lcrop|harl|tdot|Har|jcy|a(?' . '>gger|leth|shv|rr)|c(?' . '>aron|y)|e' .
		'(?' . '>mptyv|lta|g)|f(?' . '>isht|r)|i(?' . '>amond(?' . '>suit|)|sin|' .
		'v(?' . '>ide|onx))|o(?' . '>ublebarwedge|wndownarrows|llar|pf|t(?' . '>' .
		'eqdot|))|r(?' . '>bkarow|c(?' . '>orn|rop))|s(?' . '>trok|ol|c(?' . '>r' .
		'|y))|z(?' . '>igrarr|cy))|e(?' . '>rarr|dot|fr|a(?' . '>cute|ster)|c(?' .
		'>aron|ir(?' . '>c|)|y)|g(?' . '>rave|s(?' . '>dot|)|)|l(?' . '>inters|l' .
		'|s(?' . '>dot|)|)|m(?' . '>acr|pty|sp(?' . '>1(?' . '>3|4)|))|n(?' . '>' .
		'sp|g)|o(?' . '>gon|pf)|p(?' . '>lus|ar(?' . '>sl|)|si)|q(?' . '>vparsl|' .
		'colon|u(?' . '>ivDD|als|est))|s(?' . '>dot|cr|im)|t(?' . '>a|h)|u(?' .
		'>ml|ro)|x(?' . '>cl|p(?' . '>onentiale|ectation)))|f(?' . '>allingdotse' .
		'q|partint|emale|ilig|jlig|nof|scr|cy|f(?' . '>ilig|l(?' . '>lig|ig)|r)|' .
		'l(?' . '>lig|tns|at)|o(?' . '>pf|r(?' . '>all|kv))|r(?' . '>own|a(?' .
		'>sl|c(?' . '>45|78|1(?' . '>3|4|5|6|8)|2(?' . '>3|5)|3(?' . '>4|5|8)|5(' .
		'?' . '>6|8)))))|g(?' . '>vertneqq|breve|imel|rave|dot|jcy|opf|El|fr|a(?' .
		'>cute|mma(?' . '>d|)|p)|c(?' . '>irc|y)|e(?' . '>qq|s(?' . '>dot(?' .
		'>o(?' . '>l|)|)|cc|l(?' . '>es|)|)|)|g|l(?' . '>E|a|j|)|n(?' . '>sim|ap' .
		'|e(?' . '>qq|))|s(?' . '>cr|im(?' . '>e|l))|t(?' . '>quest|lPar|c(?' .
		'>ir|c)|r(?' . '>eqless|arr|dot)|))|h(?' . '>circ|Arr|fr|a(?' . '>irsp|l' .
		'f|r(?' . '>dcy|r(?' . '>cir|w|)))|e(?' . '>arts|llip|rcon)|o(?' . '>mth' .
		't|rbar|arr|pf)|s(?' . '>trok|cr)|y(?' . '>bull|phen))|i(?' . '>acute|gr' .
		'ave|quest|tilde|jlig|prod|fr|c(?' . '>irc|y|)|e(?' . '>xcl|cy)|i(?' .
		'>iint|nfin|ota)|m(?' . '>ped|of|a(?' . '>gline|cr))|n(?' . '>care|odot|' .
		'fin(?' . '>tie|)|t(?' . '>larhk|cal))|o(?' . '>gon|cy|pf|ta)|s(?' . '>c' .
		'r|in(?' . '>dot|E|s(?' . '>v|)|v))|u(?' . '>kcy|ml))|j(?' . '>math|ukcy' .
		'|opf|fr|c(?' . '>irc|y)|s(?' . '>ercy|cr))|k(?' . '>green|appa|hcy|jcy|' .
		'opf|scr|fr|c(?' . '>edil|y))|l(?' . '>vertneqq|Barr|Har|jcy|par(?' . '>' .
		'lt|)|gE|ur(?' . '>dshar|uhar)|A(?' . '>tail|arr)|E|a(?' . '>emptyv|cute' .
		'|gran|mbda|quo|ng(?' . '>le|d)|rr(?' . '>bfs|sim|fs|hk|lp|pl|tl|)|p|t(?' .
		'>ail|e(?' . '>s|)|))|b(?' . '>arr|brk|r(?' . '>ac(?' . '>e|k)|k(?' . '>' .
		'sl(?' . '>d|u)|e)))|c(?' . '>aron|e(?' . '>dil|il)|y)|d(?' . '>ca|sh|r(' .
		'?' . '>ushar|dhar))|e(?' . '>ft(?' . '>rightharpoons|harpoon(?' . '>dow' .
		'n|up))|q|s(?' . '>dot(?' . '>o(?' . '>r|)|)|cc|g(?' . '>es|)|s(?' . '>d' .
		'ot|gtr|eq(?' . '>qgtr|gtr))|))|f(?' . '>isht|r)|h(?' . '>arul|blk)|l(?' .
		'>corner|hard|arr|tri|)|m(?' . '>idot|oust)|n(?' . '>sim|ap|e(?' . '>qq|' .
		'))|o(?' . '>oparrowright|ngleftarrow|times|a(?' . '>ng|rr)|p(?' . '>lus' .
		'|ar|f)|w(?' . '>ast|bar)|z(?' . '>enge|f))|r(?' . '>hard|arr|tri|m)|s(?' .
		'>aquo|trok|cr|im(?' . '>e|g))|t(?' . '>quest|hree|imes|larr|c(?' . '>ir' .
		'|c)|r(?' . '>Par|i)|))|m(?' . '>DDot|dash|lcp|scr|fr|ho|a(?' . '>rker|c' .
		'r|l(?' . '>tese|e)|p)|c(?' . '>omma|y)|i(?' . '>cro|nus(?' . '>d(?' .
		'>u|)|)|d(?' . '>cir|))|o(?' . '>dels|pf)|u(?' . '>map|))|n(?' . '>dash|' .
		'jcy|fr|is(?' . '>d|)|G(?' . '>g|t)|L(?' . '>eftarrow|l|t(?' . '>v|))|V(' .
		'?' . '>Dash|dash)|a(?' . '>cute|bla|tur(?' . '>als|)|ng|p(?' . '>prox|i' .
		'd|os|E))|b(?' . '>ump(?' . '>e|)|sp)|c(?' . '>edil|ong(?' . '>dot|)|up|' .
		'a(?' . '>ron|p)|y)|e(?' . '>arhk|xist|Arr|dot|sim)|g(?' . '>sim|tr|e(?' .
		'>q|s))|h(?' . '>Arr|par)|l(?' . '>sim|tri(?' . '>e|)|dr|E|e(?' . '>ft(?' .
		'>rightarrow|arrow)|s))|o(?' . '>pf|t(?' . '>niv(?' . '>a|b|c)|in(?' .
		'>dot|E|v(?' . '>b|c)|)|))|p(?' . '>olint|ar(?' . '>allel|sl|t)|r)|r(?' .
		'>Arr|arr(?' . '>c|w|))|s(?' . '>hortmid|ime|cr|u(?' . '>b(?' . '>E|)|p(' .
		'?' . '>set(?' . '>eqq|)|)))|t(?' . '>riangleright|ilde|lg)|u(?' . '>m(?' .
		'>ero|sp|)|)|v(?' . '>infin|Dash|Harr|dash|sim|ap|g(?' . '>e|t)|l(?' .
		'>Arr|e|t(?' . '>rie|))|r(?' . '>trie|Arr))|w(?' . '>near|Arr|ar(?' . '>' .
		'row|hk)))|o(?' . '>elig|hbar|vbar|opf|uml|ti(?' . '>mesas|lde)|S|a(?' .
		'>cute|st)|c(?' . '>ir(?' . '>c|)|y)|d(?' . '>blac|sold|ash|iv)|f(?' .
		'>cir|r)|g(?' . '>rave|on|t)|l(?' . '>arr|ine|c(?' . '>ross|ir)|t)|m(?' .
		'>acr|ega|i(?' . '>cron|nus|d))|p(?' . '>erp|ar)|r(?' . '>slope|igof|arr' .
		'|or|d(?' . '>erof|f|m|)|v|)|s(?' . '>lash|ol))|p(?' . '>uncsp|ar(?' .
		'>a|s(?' . '>im|l)|t)|cy|er(?' . '>tenk|cnt|iod|mil|p)|fr|h(?' . '>one|i' .
		')|i(?' . '>tchfork|v|)|l(?' . '>anck(?' . '>h|)|us(?' . '>acir|cir|sim|' .
		'two|mn|d(?' . '>o|u)|e|))|o(?' . '>intint|und|pf)|r(?' . '>urel|ime(?' .
		'>s|)|ec(?' . '>approx|sim|eq|n(?' . '>approx|eqq|sim)|)|E|o(?' . '>d|f(' .
		'?' . '>alar|line|surf)|p))|s(?' . '>cr|i))|q(?' . '>prime|opf|scr|fr|u(' .
		'?' . '>atint|est|ot))|r(?' . '>uluhar|moust|nmid|rarr|Har|lm|A(?' . '>t' .
		'ail|arr)|a(?' . '>emptyv|quo|ng(?' . '>d|e)|rr(?' . '>bfs|sim|ap|fs|hk|' .
		'pl|tl|c|w)|c(?' . '>ute|e)|t(?' . '>ail|io(?' . '>nals|)))|b(?' . '>brk' .
		'|rk(?' . '>sl(?' . '>d|u)|e))|c(?' . '>aron|edil|ub|y)|d(?' . '>ldhar|q' .
		'uo|ca|sh)|e(?' . '>aline|ct|g)|f(?' . '>isht|r)|h(?' . '>ar(?' . '>d|u(' .
		'?' . '>l|))|o(?' . '>v|))|i(?' . '>singdotseq|ghtleft(?' . '>harpoons|a' .
		'rrows)|ng)|o(?' . '>times|a(?' . '>ng|rr)|p(?' . '>lus|ar|f))|p(?' . '>' .
		'polint|ar(?' . '>gt|))|s(?' . '>aquo|cr|h|q(?' . '>uo|b))|t(?' . '>hree' .
		'|imes|ri(?' . '>ltri|))|x)|s(?' . '>padesuit|acute|bquo|rarr|zlig|dot(?' .
		'>b|e|)|fr|c(?' . '>polint|aron|edil|irc|E|n(?' . '>sim|E)|y)|e(?' . '>a' .
		'rhk|swar|Arr|ct|mi|xt)|h(?' . '>ortparallel|arp|c(?' . '>hcy|y)|y)|i(?' .
		'>gma(?' . '>v|)|m(?' . '>plus|rarr|dot|eq|ne|g(?' . '>E|)|l(?' . '>E|)|' .
		'))|m(?' . '>eparsl|ashp|ile|t(?' . '>e(?' . '>s|)|))|o(?' . '>ftcy|pf|l' .
		'(?' . '>b(?' . '>ar|)|))|q(?' . '>uarf|su(?' . '>pset|b)|c(?' . '>ap(?' .
		'>s|)|up(?' . '>s|)))|s(?' . '>etmn|cr)|t(?' . '>raight(?' . '>epsilon|p' .
		'hi)|ar(?' . '>f|))|u(?' . '>cc(?' . '>curlyeq|napprox|approx|)|ng|b(?' .
		'>edot|mult|plus|rarr|dot|E|s(?' . '>etneq(?' . '>q|)|im|u(?' . '>b|p))|' .
		')|m|p(?' . '>larr|mult|plus|hs(?' . '>ol|ub)|nE|1|2|3|d(?' . '>sub|ot)|' .
		'e(?' . '>dot|)|s(?' . '>et(?' . '>eqq|neq)|im|u(?' . '>b|p))|))|w(?' .
		'>nwar|Arr|ar(?' . '>hk|r)))|t(?' . '>woheadrightarrow|elrec|prime|fr|a(' .
		'?' . '>rget|u)|c(?' . '>aron|edil|y)|h(?' . '>orn|e(?' . '>re4|ta(?' .
		'>sym|)))|i(?' . '>mes(?' . '>b(?' . '>ar|)|d|)|nt)|o(?' . '>ea|p(?' .
		'>bot|cir|f(?' . '>ork|)))|r(?' . '>pezium|ade|i(?' . '>angle(?' . '>dow' .
		'n|q|)|minus|plus|time|dot|sb))|s(?' . '>trok|hcy|c(?' . '>r|y)))|u(?' .
		'>wangle|grave|macr|Har|scr|uml|br(?' . '>eve|cy)|a(?' . '>cute|rr)|c(?' .
		'>irc|y)|d(?' . '>blac|arr|har)|f(?' . '>isht|r)|h(?' . '>arl|blk)|l(?' .
		'>tri|c(?' . '>orner|rop))|o(?' . '>gon|pf)|p(?' . '>uparrows|si(?' . '>' .
		'h|))|r(?' . '>ing|tri|c(?' . '>orner|rop))|t(?' . '>ilde|dot))|v(?' .
		'>zigzag|dash|nsub|rtri|Bar(?' . '>v|)|opf|cy|fr|a(?' . '>ngrt|r(?' . '>' .
		'triangleleft|supsetneqq|kappa))|e(?' . '>llip|rt|e(?' . '>bar|eq))|s(?' .
		'>cr|u(?' . '>pne|bn(?' . '>E|e))))|w(?' . '>circ|opf|scr|ed(?' . '>bar|' .
		'geq)|fr|p|r)|x(?' . '>wedge|hArr|lArr|map|nis|scr|vee|fr|i|o(?' . '>dot' .
		'|pf))|y(?' . '>icy|opf|scr|ac(?' . '>ute|y)|en|fr|c(?' . '>irc|y)|u(?' .
		'>cy|ml))|z(?' . '>igrarr|acute|dot|eta|hcy|opf|scr|fr|c(?' . '>aron|y)|' .
		'w(?' . '>nj|j))|#(?' . '>\d+|x[0-9a-fA-F]+));';

	/**
	 * Regular expression to match all forms of the non-breaking space entity.
	 */
	public const ENT_NBSP = '&(?' . '>nbsp|#(?' . '>x0*A0|0*160));';

	/**
	 * @var string
	 *
	 * Used to force the browser not to collapse tabs.
	 *
	 * This will normally be replaced in the final output with a real tab
	 * character wrapped in a span with "white-space: pre" applied to it.
	 * But if this substitute string somehow makes it into the final output,
	 * it will still look like an appropriately sized string of white space.
	 */
	public const TAB_SUBSTITUTE = "\u{200B}\u{2007}\u{2007}\u{2007}\u{2007}\u{200B}";

	/**************************
	 * Public static properties
	 **************************/

	/**
	 * @var array
	 *
	 * SMF's venerable $context variable, now available as Utils::$context.
	 */
	public static $context = [
		// We always use UTF-8, but some old mods might want to check.
		'utf8' => true,
		'character_set' => 'UTF-8',
		// Define a list of icons used across multiple places.
		'stable_icons' => [
			'xx', 'thumbup', 'thumbdown', 'exclamation', 'question', 'lamp',
			'smiley', 'angry', 'cheesy', 'grin', 'sad', 'wink', 'poll', 'moved',
			'recycled', 'clip',
		],
		// Define an array for custom profile fields placements.
		'cust_profile_fields_placement' => [
			'standard',
			'icons',
			'above_signature',
			'below_signature',
			'below_avatar',
			'above_member',
			'bottom_poster',
			'before_member',
			'after_member',
		],
		// Define an array for content-related <meta> elements (e.g. description,
		// keywords, Open Graph) for the HTML head.
		'meta_tags' => [],
		// Define an array of allowed HTML tags.
		'allowed_html_tags' => [
			'<img>',
			'<div>',
		],
		// Define a list of allowed tags for descriptions.
		'description_allowed_tags' => [
			'abbr', 'anchor', 'b', 'br', 'center', 'color', 'font', 'hr', 'i',
			'img', 'iurl', 'left', 'li', 'list', 'ltr', 'pre', 'right', 's',
			'sub', 'sup', 'table', 'td', 'tr', 'u', 'url',
		],
		// Define a list of deprecated BBC tags.
		// Even when enabled, they'll only work in old posts and not new ones.
		'legacy_bbc' => [
			'acronym', 'bdo', 'black', 'blue', 'flash', 'ftp', 'glow',
			'green', 'move', 'red', 'shadow', 'white',
		],
		// Define a list of BBC tags that require permissions to use.
		'restricted_bbc' => [
			'html',
		],
		'show_spellchecking' => false,
	];

	/**
	 * @var array
	 *
	 * Backward compatibility aliases of various utility functions.
	 */
	public static $smcFunc = [
		'entity_decode' => __CLASS__ . '::entityDecode',
		'sanitize_entities' => __CLASS__ . '::sanitizeEntities',
		'entity_fix' => __CLASS__ . '::entityFix',
		'htmlspecialchars' => __CLASS__ . '::htmlspecialchars',
		'htmltrim' => __CLASS__ . '::htmlTrim',
		'strlen' => __CLASS__ . '::entityStrlen',
		'strpos' => __CLASS__ . '::entityStrpos',
		'substr' => __CLASS__ . '::entitySubstr',
		'strtolower' => __CLASS__ . '::strtolower',
		'strtoupper' => __CLASS__ . '::strtoupper',
		'ucfirst' => __CLASS__ . '::ucfirst',
		'ucwords' => __CLASS__ . '::ucwords',
		'convert_case' => __CLASS__ . '::convertCase',
		'normalize' => __CLASS__ . '::normalize',
		'truncate' => __CLASS__ . '::truncate',
		'json_encode' => __CLASS__ . '::jsonEncode',
		'json_decode' => __CLASS__ . '::jsonDecode',
		'random_int' => __CLASS__ . '::randomInt',
		'random_bytes' => __CLASS__ . '::randomBytes',
	];

	/****************************
	 * Internal static properties
	 ****************************/

	/**
	 * @var array
	 *
	 * BackwardCompatibility settings for this class.
	 */
	private static $backcompat = [
		'prop_names' => [
			'context' => 'context',
			'smcFunc' => 'smcFunc',
		],
	];

	/***********************
	 * Public static methods
	 ***********************/

	/**
	 * (Re)initializes some $context values that need to be set dynamically.
	 */
	public static function load(): void
	{
		// Used to force browsers to download fresh CSS and JavaScript when necessary
		if (isset(Config::$modSettings['browser_cache'])) {
			self::$context['browser_cache'] = '?' . preg_replace('~\W~', '', strtolower(SMF_FULL_VERSION)) . '_' . Config::$modSettings['browser_cache'];
		}

		// Load up our $context['server'] data for backwards compatibility
		Sapi::load();

		if (!empty(Config::$modSettings['restricted_bbc'])) {
			self::$context['restricted_bbc'] = array_unique(array_merge(self::$context['restricted_bbc'], explode(',', Config::$modSettings['restricted_bbc'])));
		}

		if (!empty(Config::$backward_compatibility) && DebugUtils::isDebugEnabled()) {
			self::$context['debug'] = &DebugUtils::$logged;
		}
	}

	/**
	 * Decodes and sanitizes named and numerical character entities.
	 *
	 * @param string $string The string in which to decode entities.
	 * @param int $flags Flags to pass to html_entity_decode.
	 * 		Default: ENT_QUOTES | ENT_HTML5.
	 * @param bool $nbsp_to_space If true, decode '&nbsp;' to space character.
	 * 		Default: false.
	 * @return string The string with the entities decoded.
	 */
	public static function entityDecode(string $string, int $flags = ENT_QUOTES | ENT_HTML5, bool $nbsp_to_space = false): string
	{
		// Don't waste time on empty strings.
		if (trim($string) === '') {
			return $string;
		}

		// Enables consistency with the behaviour of self::htmlspecialcharsDecode().
		if ($nbsp_to_space) {
			$string = preg_replace('~' . self::ENT_NBSP . '~u', ' ', $string);
		}

		// Do the deed.
		$string = html_entity_decode($string, $flags, 'UTF-8');

		// Remove any illegal character entities.
		$string = self::sanitizeEntities($string);

		return $string;
	}

	/**
	 * Fixes double-encoded entities in a string.
	 *
	 * @param string $string The string.
	 * @return string The fixed string.
	 */
	public static function entityFix(string $string): string
	{
		return preg_replace('~&amp;(' . substr(self::ENT_LIST, 1, -1) . ');~', '&$1;', $string);
	}

	/**
	 * Replaces numeric entities for invalid characters with a substitute.
	 *
	 * The default substitute is the entity for the replacement character U+FFFD
	 * (a.k.a. the question-mark-in-a-box).
	 *
	 * !!! Warning !!! Setting $substitute to '' in order to delete invalid
	 * entities from the string can create unexpected security problems. See
	 * https://www.unicode.org/reports/tr36/#Deletion_of_Noncharacters for an
	 * explanation.
	 *
	 * @param string $string The string to sanitize.
	 * @param string $substitute Replacement for the invalid entities.
	 *      Default: '&#65533;'
	 * @return string The sanitized string.
	 */
	public static function sanitizeEntities(string $string, string $substitute = '&#65533;'): string
	{
		if (!str_contains($string, '&#')) {
			return $string;
		}

		// Disallow entities for control characters, non-characters, etc.
		return preg_replace_callback(
			'~(&#(0*\d{1,7}|x0*[0-9a-fA-F]{1,6});)~',
			function ($matches) use ($substitute) {
				$num = $matches[2][0] === 'x' ? hexdec(substr($matches[2], 1)) : (int) $matches[2];

				if (
					// Control characters (except \t, \n, and \r).
					($num < 0x20 && $num !== 0x9 && $num !== 0xA && $num !== 0xD)
					|| ($num >= 0x7F && $num < 0xA0)

					// UTF-16 surrogate pairs.
					|| ($num >= 0xD800 && $num <= 0xDFFF)

					// Code points that are guaranteed never to be characters.
					|| ($num >= 0xFDD0 && $num <= 0xFDEF)
					|| (\in_array($num % 0x10000, [0xFFFE, 0xFFFF]))

					// Out of range.
					|| $num > 0x10FFFF
				) {
					return $substitute;
				}

				return '&#' . $num . ';';
			},
			(string) $string,
		);
	}

	/**
	 * Replaces invalid characters with a substitute.
	 *
	 * !!! Warning !!! Setting $substitute to '' in order to delete invalid
	 * characters from the string can create unexpected security problems. See
	 * https://www.unicode.org/reports/tr36/#Deletion_of_Noncharacters for an
	 * explanation.
	 *
	 * @param string $string The string to sanitize.
	 * @param int $level Controls filtering of invisible formatting characters.
	 *      0: Allow valid formatting characters. Use for sanitizing text in posts.
	 *      1: Allow necessary formatting characters. Use for sanitizing usernames.
	 *      2: Disallow all formatting characters. Use for internal comparisons
	 *         only, such as in the word censor, search contexts, etc.
	 *      Default: 0.
	 * @param string $substitute Replacement string for the invalid characters.
	 *      Default: the Unicode replacement character (U+FFFD).
	 * @return string|false The sanitized string, or false on failure.
	 */
	public static function sanitizeChars(string $string, int $level = 0, string $substitute = "\u{FFFD}"): string|false
	{
		$string = (string) $string;
		$level = min(max((int) $level, 0), 2);

		// Fix any invalid byte sequences.
		// For UTF-8, this preg_match test is much faster than mb_check_encoding.
		if (@preg_match('//u', $string) === false && preg_last_error() === PREG_BAD_UTF8_ERROR) {
			// mb_convert_encoding will replace invalid byte sequences with our substitute.
			if (\is_callable('mb_convert_encoding')) {
				$substitute_ord = $substitute === '' ? 'none' : mb_ord($substitute, 'UTF-8');

				$mb_substitute_character = mb_substitute_character();
				mb_substitute_character($substitute_ord);

				$string = mb_convert_encoding($string, 'UTF-8', 'UTF-8');

				mb_substitute_character($mb_substitute_character);
			} else {
				return false;
			}
		}

		// Fix any weird vertical space characters.
		$string = Utils::normalizeSpaces($string, true);

		// Deal with unwanted control characters, invisible formatting characters, and other creepy-crawlies.
		$string = (string) Unicode\Utf8String::create($string)->sanitizeInvisibles($level, $substitute);

		return $string;
	}

	/**
	 * Normalizes space characters and line breaks.
	 *
	 * @param string $string The string to sanitize.
	 * @param bool $vspace If true, replaces all line breaks and vertical space
	 *      characters with "\n". Default: true.
	 * @param bool $hspace If true, replaces horizontal space characters with a
	 *      plain " " character. (Note: tabs are not replaced unless the
	 *      'replace_tabs' option is supplied.) Default: false.
	 * @param array $options An array of boolean options. Possible values are:
	 *      - no_breaks: Vertical spaces are replaced by " " instead of "\n".
	 *      - replace_tabs: If true, tabs are replaced by " " chars.
	 *      - collapse_hspace: If true, removes extra horizontal spaces.
	 * @return string|false The sanitized string, or false on failure.
	 */
	public static function normalizeSpaces(string $string, bool $vspace = true, bool $hspace = false, array $options = []): string|false
	{
		$string = (string) $string;
		$vspace = !empty($vspace);
		$hspace = !empty($hspace);

		if (!$vspace && !$hspace) {
			return $string;
		}

		$options['no_breaks'] = !empty($options['no_breaks']);
		$options['collapse_hspace'] = !empty($options['collapse_hspace']);
		$options['replace_tabs'] = !empty($options['replace_tabs']);

		$patterns = [];
		$replacements = [];

		if ($vspace) {
			// \R is like \v, except it handles "\r\n" as a single unit.
			$patterns[] = '/\R/u';
			$replacements[] = $options['no_breaks'] ? ' ' : "\n";
		}

		if ($hspace) {
			// Interesting fact: Unicode properties like \p{Zs} work even when not in UTF-8 mode.
			$patterns[] = '/' . ($options['replace_tabs'] ? '\h' : '\p{Zs}') . ($options['collapse_hspace'] ? '+' : '') . '/u';
			$replacements[] = ' ';
		}

		return preg_replace($patterns, $replacements, $string);
	}

	/**
	 * Wrapper for standard htmlspecialchars() that additionally normalizes and
	 * sanitizes the string.
	 *
	 * @param string $string The string being converted.
	 * @param int $flags Bitmask of flags to pass to \htmlspecialchars().
	 *    Default: ENT_COMPAT.
	 * @param string $encoding Character encoding. Default: 'UTF-8'.
	 * @param bool $double_encode Whether to encode apersands in existing
	 *    entities (e.g. '&quot;' --> '&amp;quot;'). Default: true.
	 * @return string The converted string.
	 */
	public static function htmlspecialchars(string $string, int $flags = ENT_COMPAT, string $encoding = 'UTF-8', bool $double_encode = true): string
	{
		return self::sanitizeEntities(htmlspecialchars(self::normalize($string), $flags, $encoding, $double_encode));
	}

	/**
	 * Recursively applies self::htmlspecialchars() to all elements of an array.
	 *
	 * Only affects values.
	 *
	 * Note that the default value of $flags is ENT_COMPAT, whereas SMF 2.x's
	 * htmlspecialchars__recursive() function always used ENT_QUOTES.
	 *
	 * @param mixed $var The string or array of strings to add entities to
	 * @param int $flags Bitmask of flags to pass to \htmlspecialchars().
	 *    Default: ENT_COMPAT.
	 * @param string $encoding Character encoding. Default: 'UTF-8'.
	 * @param bool $double_encode Whether to encode apersands in existing
	 *    entities (e.g. '&quot;' --> '&amp;quot;'). Default: true.
	 * @return array|string The string or array of strings with entities added
	 */
	public static function htmlspecialcharsRecursive(mixed $var, int $flags = ENT_COMPAT, string $encoding = 'UTF-8', bool $double_encode = true): array|string
	{
		static $level = 0;

		if (!\is_array($var)) {
			return self::htmlspecialchars((string) $var, $flags, $encoding, $double_encode);
		}

		// Add the htmlspecialchars to every element.
		foreach ($var as $k => $v) {
			if ($level > 25) {
				$var[$k] = null;
			} else {
				$level++;
				$var[$k] = self::htmlspecialcharsRecursive($v, $flags, $encoding, $double_encode);
				$level--;
			}
		}

		return $var;
	}

	/**
	 * Replaces special entities in strings with the real characters.
	 *
	 * Functionally equivalent to htmlspecialchars_decode(), except that this also
	 * replaces '&nbsp;' with a simple space character.
	 *
	 * @param string $string A string.
	 * @param int $flags Bitmask of flags to pass to \htmlspecialchars().
	 *    Default: ENT_QUOTES.
	 * @param string $encoding Character encoding. Default: 'UTF-8'.
	 * @return string|false The string without entities, or false on failure.
	 */
	public static function htmlspecialcharsDecode(string $string, int $flags = ENT_QUOTES, string $encoding = 'UTF-8'): string|false
	{
		return preg_replace('/' . self::ENT_NBSP . '/u', ' ', htmlspecialchars_decode($string, $flags));
	}

	/**
	 * Recursively applies self::htmlspecialcharsDecode() to all elements of an
	 * array.
	 *
	 * Only affects values.
	 *
	 * @param mixed $var The string or array of strings to add entities to
	 * @param int $flags Bitmask of flags to pass to \htmlspecialchars().
	 *    Default: ENT_COMPAT.
	 * @param string $encoding Character encoding. Default: 'UTF-8'.
	 * @return array|string The string or array of strings without entities.
	 */
	public static function htmlspecialcharsDecodeRecursive(mixed $var, int $flags = ENT_COMPAT, string $encoding = 'UTF-8'): array|string
	{
		static $level = 0;

		if (!\is_array($var)) {
			return self::htmlspecialcharsDecode((string) $var, $flags, $encoding);
		}

		// Decode the htmlspecialchars in every element.
		foreach ($var as $k => $v) {
			if ($level > 25) {
				$var[$k] = null;
			} else {
				$level++;
				$var[$k] = self::htmlspecialcharsDecodeRecursive($v, $flags, $encoding);
				$level--;
			}
		}

		return $var;
	}

	/**
	 * Like standard ltrim(), except that it also trims &nbsp; entities, control
	 * characters, and Unicode whitespace characters beyond the ASCII range.
	 *
	 * @param string $string The string.
	 * @return string|false The trimmed string, or false on failure.
	 */
	public static function htmlTrimLeft(string $string): string|false
	{
		return preg_replace('~^(?' . '>[\p{Z}\p{C}]|' . self::ENT_NBSP . ')+~u', '', self::sanitizeEntities($string));
	}

	/**
	 * Like standard rtrim(), except that it also trims &nbsp; entities, control
	 * characters, and Unicode whitespace characters beyond the ASCII range.
	 *
	 * @param string $string The string.
	 * @return string|false The trimmed string, or false on failure.
	 */
	public static function htmlTrimRight(string $string): string|false
	{
		return preg_replace('~(?' . '>[\p{Z}\p{C}]|' . self::ENT_NBSP . ')+$~u', '', self::sanitizeEntities($string));
	}

	/**
	 * Like standard trim(), except that it also trims &nbsp; entities, control
	 * characters, and Unicode whitespace characters beyond the ASCII range.
	 *
	 * @param string $string The string.
	 * @return string|false The trimmed string, or false on failure.
	 */
	public static function htmlTrim(string $string): string|false
	{
		return preg_replace('~^(?' . '>[\p{Z}\p{C}]|' . self::ENT_NBSP . ')+|(?' . '>[\p{Z}\p{C}]|' . self::ENT_NBSP . ')+$~u', '', self::sanitizeEntities($string));
	}

	/**
	 * Recursively applies self::htmlTrim to all elements of an array.
	 *
	 * Only affects values.
	 *
	 * @param array|string $var The string or array of strings to trim.
	 * @return array|string|false The trimmed string or array of trimmed strings.
	 */
	public static function htmlTrimRecursive(array|string $var): array|string|false
	{
		static $level = 0;

		// Remove spaces (32), tabs (9), returns (13, 10, and 11), nulls (0), and hard spaces. (160)
		if (!\is_array($var)) {
			return self::htmlTrim($var);
		}

		// Go through all the elements and remove the whitespace.
		foreach ($var as $k => $v) {
			if ($level > 25) {
				$var[$k] = null;
			} else {
				$level++;
				$var[$k] = self::htmlTrimRecursive($v);
				$level--;
			}
		}

		return $var;
	}

	/**
	 * Like standard grapheme_strlen(), except that it counts HTML entities as
	 * single characters. This essentially amounts to getting the length of
	 * the string as it would appear to a human reader.
	 *
	 * @param string $string The string.
	 * @return int The length of the string.
	 */
	public static function entityStrlen(string $string): int
	{
		return grapheme_strlen(self::entityDecode($string));
	}

	/**
	 * Like standard grapheme_strpos(), except that it counts HTML entities as
	 * single characters.
	 *
	 * @param string $haystack The string to search in.
	 * @param string $needle The substring to search for.
	 * @param int $offset Search offset within $haystack.
	 * @return int|false Position of $needle in $haystack, or false on failure.
	 */
	public static function entityStrpos(string $haystack, string $needle, int $offset = 0): int|false
	{
		return grapheme_strpos(self::entityDecode($haystack), self::entityDecode($needle), $offset);
	}

	/**
	 * Like standard grapheme_substr(), except that it counts HTML entities as
	 * single characters.
	 *
	 * @param string $string The input string.
	 * @param int $offset Offset where substring will start.
	 * @param int|null $length Maximum length, in characters, of the substring.
	 * @return string The substring.
	 */
	public static function entitySubstr(string $string, int $offset, ?int $length = null): string
	{
		if (!str_contains($string, '&')) {
			return (string) grapheme_substr($string, $offset, $length);
		}

		return implode('', \array_slice(self::entityStrSplit($string), $offset, $length));
	}

	/**
	 * Like standard grapheme_str_split(), except that it counts HTML entities
	 * as single characters.
	 *
	 * @param string $string The input string.
	 * @param int $length Maximum character length of the substrings to return.
	 * @return array The extracted substrings.
	 */
	public static function entityStrSplit(string $string, int $length = 1): array
	{
		if ($length < 1) {
			throw new \ValueError(__METHOD__ . ': Argument #2 ($length) must be greater than 0');
		}

		if (!str_contains($string, '&')) {
			return (array) grapheme_str_split($string, $length);
		}

		return (array) preg_split('~((?:' . self::ENT_LIST . '|\X){' . $length . '})~u', self::sanitizeEntities($string), -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
	}

	/**
	 * Truncates a string to fit within the specified byte length, while making
	 * sure not to cut in the middle of an HTML entity or multi-byte character.
	 *
	 * The difference between this and the entitySubstr method is that this
	 * truncates the string to fit into a certain byte length, whereas
	 * entitySubstr truncates to fit into a certain visual character length.
	 * This difference is important when dealing with Unicode.
	 *
	 * @param string $string The input string.
	 * @param int $length The maximum length, in bytes, of the returned string.
	 * @return string|false The truncated string, or false on error.
	 */
	public static function truncate(string $string, int $length): string|false
	{
		$string = self::sanitizeEntities($string);

		while (\is_string($string) && \strlen($string) > $length) {
			$string = preg_replace('~(?:' . self::ENT_LIST . '|\X)$~u', '', $string);
		}

		return $string;
	}

	/**
	 * Like Utils::entitySubstr(), except that this also appends an ellipsis
	 * to the returned string to indicate that it was truncated (unless it
	 * wasn't truncated because it was already short enough).
	 *
	 * @param string $subject The string.
	 * @param int $len How many characters to limit it to.
	 * @return string The shortened string.
	 */
	public static function shorten(string $subject, int $len): string
	{
		// It was already short enough!
		if (self::entityStrlen($subject) <= $len) {
			return $subject;
		}

		// Truncate it and append an ellipsis.
		return self::entitySubstr($subject, 0, $len) . '...';
	}

	/**
	 * Performs Unicode normalization on a UTF-8 string.
	 *
	 * Note that setting $form to 'kc_casefold' will cause the string's case to
	 * be folded and will also remove all "default ignorable code points" from
	 * the string. It should be used (1) when validating identifier strings that
	 * must be unambiguously unique, such as domain names, file names, or even
	 * SMF user names, or (2) when performing caseless matching of strings, such
	 * as when performing a search or checking for censored words in a post.
	 *
	 * @param string $string The input string.
	 * @param string $form A Unicode normalization form: 'c', 'd', 'kc', 'kd',
	 *    or 'kc_casefold'.
	 * @return string The normalized string.
	 */
	public static function normalize(string $string, string $form = 'c'): string
	{
		return (string) Unicode\Utf8String::create($string)->normalize($form);
	}

	/**
	 * Performs case conversion on UTF-8 strings.
	 *
	 * Similar to, but with more capabilities than, mb_convert_case().
	 *
	 * Note that setting $form to 'kc_casefold' is not the same as setting $case
	 * to 'fold' and $form to 'kc'; specifically, setting $case to 'fold' and
	 * $form to 'kc' does not remove "default ignorable code points" from the
	 * string, whereas setting $form to 'kc_casefold' does. See notes on the
	 * normalize() method for more information about when 'kc_casefold' should
	 * be used.
	 *
	 * @param string $string The input string.
	 * @param string $case One of 'upper', 'lower', 'fold', 'title', 'ucfirst',
	 *    or 'ucwords'.
	 * @param bool $simple If true, use simple maps instead of full maps.
	 *    Default: false.
	 * @param string $form A Unicode normalization form: 'c', 'd', 'kc', 'kd',
	 *    or 'kc_casefold'.
	 * @return string The normalized string.
	 */
	public static function convertCase(string $string, string $case, bool $simple = false, string $form = 'c'): string
	{
		// Convert numeric entities to characters, except special ones.
		if (str_contains($string, '&#')) {
			$string = strtr(self::sanitizeEntities($string), [
				'&#34;' => '&quot;',
				'&#38;' => '&amp;',
				'&#39;' => '&apos;',
				'&#60;' => '&lt;',
				'&#62;' => '&gt;',
				'&#160;' => '&nbsp;',
			]);

			$string = mb_decode_numericentity($string, [0, 0x10FFFF, 0, 0xFFFFFF], 'UTF-8');
		}

		// Use optimized function for compatibility casefolding.
		if ($form === 'kc_casefold') {
			if ($case === 'fold') {
				$string = (string) Unicode\Utf8String::create($string)->normalize('kc_casefold');
			} else {
				$string = (string) Unicode\Utf8String::create($string)->normalize('kc_casefold')->convertCase($case, $simple);
			}
		}
		// Everything else.
		else {
			$string = (string) Unicode\Utf8String::create($string)->convertCase($case, $simple)->normalize($form);
		}

		return $string;
	}

	/**
	 * Convenience alias of Utils::convertCase($string, 'upper')
	 *
	 * @param string $string The input string.
	 * @return string The uppercase version of the input string.
	 */
	public static function strtoupper(string $string): string
	{
		return self::convertCase($string, 'upper');
	}

	/**
	 * Convenience alias of Utils::convertCase($string, 'lower')
	 *
	 * @param string $string The input string.
	 * @return string The lowercase version of the input string.
	 */
	public static function strtolower(string $string): string
	{
		return self::convertCase($string, 'lower');
	}

	/**
	 * Convenience alias of Utils::convertCase($string, 'fold')
	 *
	 * @param string $string The input string.
	 * @return string The casefolded version of the input string.
	 */
	public static function casefold(string $string): string
	{
		return self::convertCase($string, 'fold');
	}

	/**
	 * Convenience alias of Utils::convertCase($string, 'title')
	 *
	 * @param string $string The input string.
	 * @return string The titlecase version of the input string.
	 */
	public static function strtotitle(string $string): string
	{
		return self::convertCase($string, 'title');
	}

	/**
	 * Convenience alias of Utils::convertCase($string, 'ucfirst')
	 *
	 * @param string $string The input string.
	 * @return string The string, but with the first character in titlecase.
	 */
	public static function ucfirst(string $string): string
	{
		return self::convertCase($string, 'ucfirst');
	}

	/**
	 * Convenience alias of Utils::convertCase($string, 'ucwords')
	 *
	 * @param string $string The input string.
	 * @return string The string, but with the first character of each word in titlecase.
	 */
	public static function ucwords(string $string): string
	{
		return self::convertCase($string, 'ucwords');
	}

	/**
	 * Splits a string into its words, symbols, punctuation, and whitespace.
	 *
	 * E.g.: 'A red fox! 🦊' --> ['A', ' ', 'red', ' ', 'fox', '!', ' ', '🦊']
	 *
	 * @param string $string The string to split into semantic components.
	 * @return array An array of strings.
	 */
	public static function semanticSplit(string $string): array
	{
		return Unicode\Utf8String::create($string)->semanticSplit();
	}

	/**
	 * Extracts all the words in a string.
	 *
	 * Emoji characters count as words and are retained in the result.
	 * Whitespace, punctuation, and other symbols are discarded.
	 *
	 * E.g.: 'A red fox! 🦊' --> ['A', 'red', 'fox', '🦊']
	 *
	 * @param string $string The string to extract words from.
	 * @param int $level See documentation for self:sanitizeChars().
	 *      Default: 0.
	 * @return array An array of strings.
	 */
	public static function extractWords(string $string, int $level = 0): array
	{
		return array_values(Unicode\Utf8String::create($string)->extractWords($level));
	}

	/**
	 * Creates optimized regular expressions from arrays of strings.
	 *
	 * An optimized regex built using this function will be much faster than a
	 * simple regex built using `implode('|', $strings)` --- anywhere from
	 * several times to several orders of magnitude faster.
	 *
	 * However, the time required to build and execute the optimized regex is
	 * approximately equal to the time it takes to execute the simple regex.
	 * Therefore, it is usually only worth calling this method if the resulting
	 * regex will be used more than once.
	 *
	 * Because PHP places an upper limit on the allowed length of a regex, very
	 * large arrays of $strings may not fit in a single regex. Normally, the
	 * excess strings will simply be dropped. However, if the $return_array
	 * parameter is set to true, this function will build as many regexes as
	 * necessary to accommodate everything in $strings and return them in an
	 * array. You will need to iterate through all elements of the returned
	 * array in order to test all possible matches.
	 *
	 * @param array $strings An array of strings to make a regex for.
	 * @param string|null $delim Optional delimiter character to pass to preg_quote().
	 * @param bool $return_array If true, returns an array of regexes.
	 * @return string|array One or more regular expressions to match any of the
	 *    input strings.
	 */
	public static function buildRegex(array $strings, ?string $delim = null, bool $return_array = false): string|array
	{
		static $regexes = [];

		// Only strings are allowed.
		$strings = array_unique(array_map('strval', array_filter($strings, 'is_scalar')));

		// A regex to match nothing?
		if ($strings === [] || $strings === ['']) {
			return $return_array ? [''] : '';
		}

		// Don't repeat unnecessarily.
		$regex_key = md5(json_encode([$strings, $delim, $return_array]));

		if (isset($regexes[$regex_key])) {
			return $regexes[$regex_key];
		}

		// Which character encoding is being used?
		$encoding = mb_detect_encoding(implode(' ', $strings)) ?: mb_internal_encoding();

		// Optimizing is faster when we sort by length.
		$strings = array_combine($strings, array_map(fn($s) => mb_strlen($s, $encoding), $strings));
		asort($strings);
		$strings = array_map('strval', array_keys($strings));

		// Can we trim common characters from the end?
		$trailing = '';

		if (\count($strings) > 1) {
			$len = mb_strlen($strings[0], $encoding);
			$i = 1;

			while ($i < $len) {
				$last_chars = mb_substr($strings[0], -$i, null, $encoding);

				foreach ($strings as $string) {
					if (!str_ends_with($string, $last_chars)) {
						break 2;
					}
				}

				$i++;
				$trailing = $last_chars;
			}

			if (($trailing_len = mb_strlen($trailing, $encoding)) > 0) {
				$strings = array_map(fn($string) => mb_substr($string, 0, -$trailing_len, $encoding), $strings);
			}
		}

		// Build a radix tree directly from the input strings.
		$trie = [];

		foreach ($strings as $string) {
			$node = &$trie;
			$remaining = $string;

			while ($remaining !== '') {
				$branch_found = false;

				foreach ($node as $edge => &$child) {
					// PHP converts numeric keys to integers, so the XOR
					// would operate on integers instead of raw bytes.
					$edge = (string) $edge;

					// Equal bytes XOR to NUL, so count the common byte prefix.
					$common_bytes = strspn($edge ^ $remaining, "\0");

					if ($common_bytes === 0) {
						continue;
					}

					// Truncate to a complete character boundary.
					$prefix = mb_strcut($edge, 0, $common_bytes, $encoding);

					if ($prefix === '') {
						continue;
					}

					$prefix_bytes = \strlen($prefix);

					// Find the common prefix.
					$edge_remainder = substr($edge, $prefix_bytes);
					$string_remainder = substr($remaining, $prefix_bytes);

					// Split the existing branch if only part of it matched.
					if ($edge_remainder !== '') {
						unset($node[$edge]);

						$node[$prefix] = [$edge_remainder => $child];
						$child = &$node[$prefix];
					}

					if ($string_remainder === '') {
						// Create a leaf node.  This is the end of a matching path.
						$child[''] = '';
						$remaining = '';
					} else {
						$node = &$child;
						$remaining = $string_remainder;
					}

					$branch_found = true;
					break;
				}

				unset($child);

				if (!$branch_found) {
					// No matching branch: insert the remaining string.
					$node[$remaining] = ['' => ''];
					break;
				}
			}

			unset($node);
		}

		// This recursive closure turns the trie into a regular expression.
		$trie_to_regex = function (array &$trie, ?string $delim = null) use (&$trie_to_regex, $encoding) {
			static $depth = 0;
			$depth++;

			// Absolute max length for a regex is 32768, but we might need wiggle room
			$max_length = 30000;

			$regex = [];
			$length = 0;

			foreach ($trie as $key => $value) {
				$key_regex = preg_quote((string) $key, $delim);
				$new_key = $key;

				if (empty($value)) {
					$sub_regex = '';
				} else {
					$sub_regex = $trie_to_regex($value, $delim);

					if (\count($value) == 1) {
						$new_key .= strtok($sub_regex, '(?' . '>');
					} else {
						$sub_regex = '(?' . '>' . $sub_regex . ')';
					}
				}

				if ($depth > 1) {
					$regex[$new_key] = $key_regex . $sub_regex;
				} else {
					if (($length += \strlen($key_regex . $sub_regex) + 1) < $max_length || empty($regex)) {
						$regex[$new_key] = $key_regex . $sub_regex;
						unset($trie[$key]);
					} else {
						break;
					}
				}
			}

			// Sort by key length and then alphabetically
			uksort(
				$regex,
				function ($k1, $k2) use ($encoding) {
					$l1 = mb_strlen((string) $k1, $encoding);
					$l2 = mb_strlen((string) $k2, $encoding);

					if ($l1 === $l2) {
						return strcmp((string) $k1, (string) $k2);
					}

					return $l1 > $l2 ? -1 : 1;
				},
			);

			$depth--;

			return implode('|', $regex);
		};

		// Build regex (or regex array if requested)
		if ($return_array === true) {
			$regex = [];

			while (!empty($trie)) {
				$regex[] = '(?' . '>' . $trie_to_regex($trie, $delim) . ')';
			}

			if ($trailing !== '') {
				$regex = array_map(fn($r) => '(?' . '>' . $r . preg_quote($trailing, $delim) . ')', $regex);
			}
		} else {
			$regex = '(?' . '>' . $trie_to_regex($trie, $delim) . ')';

			if ($trailing !== '') {
				$regex = '(?' . '>' . $regex . preg_quote($trailing, $delim) . ')';
			}
		}

		$regexes[$regex_key] = $regex;

		return $regex;
	}

	/**
	 * Adjusts the heading levels of h1-h6 elements in a string in order to
	 * fit the needs of a particular location in the output HTML.
	 *
	 * For example, setting $modifier to 1 will change h1 into h2, h5 into h6,
	 * etc.
	 *
	 * If the adjusted tag for the heading would be invalid (e.g. h7 or h0),
	 * then the tag will be changed to a simple div.
	 *
	 * Any attributes of the adjusted elements will be preserved unchanged.
	 * For example, `<h1 class="bbc_h1">` might become `<h5 class="bbc_h1">`.
	 *
	 * As a general rule, this method should be called from theme templates
	 * rather than source files, since only the template really knows what level
	 * of adjustment is necessary.
	 *
	 * @param mixed $str The string in which to adjust heading levels.
	 *    If a non-string value is given, it will be returned unchanged.
	 * @param ?int $modifier The amount by which to adjust heading levels.
	 *    If null, all headings will be converted to div elements. Default: 0.
	 * @return mixed The adjusted version of $str.
	 */
	public static function adjustHeadingLevels(mixed $str, ?int $modifier = 0): mixed
	{
		if (!\is_string($str)) {
			return $str;
		}

		return preg_replace_callback(
			'/<(\/?)h(\d)([^>]*)>/u',
			function ($matches) use ($modifier) {
				$l = (int) $matches[2] + (int) $modifier;

				if (!\is_null($modifier) && $l >= 1 && $l <= 6) {
					return '<' . $matches[1] . 'h' . $l . $matches[3] . '>';
				}

				return '<' . $matches[1] . 'div' . $matches[3] . '>';
			},
			$str,
		);
	}

	/**
	 * Clean up the XML to make sure it doesn't contain invalid characters.
	 *
	 * See https://www.w3.org/TR/xml/#charsets
	 *
	 * @param string $string The string to clean
	 * @return string The cleaned string
	 */
	public static function cleanXml(string $string): string
	{
		$illegal_chars = [
			// Remove all ASCII control characters except \t, \n, and \r.
			"\x00", "\x01", "\x02", "\x03", "\x04", "\x05", "\x06", "\x07", "\x08",
			"\x0B", "\x0C", "\x0E", "\x0F", "\x10", "\x11", "\x12", "\x13", "\x14",
			"\x15", "\x16", "\x17", "\x18", "\x19", "\x1A", "\x1B", "\x1C", "\x1D",
			"\x1E", "\x1F",
			// Remove U-FFFE and U-FFFF
			"\xEF\xBF\xBE", "\xEF\xBF\xBF",
		];

		$string = str_replace($illegal_chars, '', $string);

		// The Unicode surrogate pair code points should never be present in our
		// strings to begin with, but if any snuck in, they need to be removed.
		if (str_contains($string, "\xED")) {
			$string = preg_replace('/[\x{D800}-\x{DFFF}]/u', '', $string);
		}

		return $string;
	}

	/**
	 * Escapes (replaces) characters in strings to make them safe for use in JavaScript
	 *
	 * @param string $string The string to escape
	 * @param bool $as_json If true, escape as double-quoted string. Default false.
	 * @return string The escaped string
	 */
	public static function escapeJavaScript(string $string, bool $as_json = false): string
	{
		$q = !empty($as_json) ? '"' : '\'';

		return $q . strtr($string, [
			"\r" => '',
			"\n" => '\\n',
			"\t" => '\\t',
			'\\' => '\\\\',
			$q => addslashes($q),
			'</' => '<' . $q . ' + ' . $q . '/',
			'<script' => '<scri' . $q . '+' . $q . 'pt',
			'<body>' => '<bo' . $q . '+' . $q . 'dy>',
			'<a href' => '<a hr' . $q . '+' . $q . 'ef',
			Config::$scripturl => $q . ' + smf_scripturl + ' . $q,
		]) . $q;
	}

	/**
	 * Recursively applies stripslashes() to all elements of an array.
	 *
	 * Affects both keys and values of arrays.
	 *
	 * @param array|string $var The string or array of strings to strip slashes from
	 * @param int $level = 0 What level we're at within the array (if called recursively)
	 * @return array|string The string or array of strings with slashes stripped
	 */
	public static function stripslashesRecursive(string|array $var, int $level = 0): array|string
	{
		if (!\is_array($var)) {
			return stripslashes($var);
		}

		// Reindex the array without slashes, this time.
		$new_var = [];

		// Strip the slashes from every element.
		foreach ($var as $k => $v) {
			$new_var[stripslashes($k)] = $level > 25 ? null : self::stripslashesRecursive($v, $level + 1);
		}

		return $new_var;
	}

	/**
	 * Recursively applies urldecode() to all elements of an array.
	 *
	 * Affects both keys and values of arrays.
	 *
	 * @param array|string $var The string or array of strings to decode
	 * @param int $level Which level we're at within the array (if called recursively)
	 * @return array|string The decoded string or array of decoded strings
	 */
	public static function urldecodeRecursive(string|array $var, int $level = 0): array|string
	{
		if (!\is_array($var)) {
			return urldecode($var);
		}

		// Reindex the array...
		$new_var = [];

		// urldecode() every element.
		foreach ($var as $k => $v) {
			$new_var[urldecode($k)] = $level > 25 ? null : self::urldecodeRecursive($v, $level + 1);
		}

		return $new_var;
	}

	/**
	 * Recursively applies database string escaping to all elements of an array.
	 *
	 * Affects both keys and values of arrays.
	 *
	 * @param array|string $var A string or array of strings to escape
	 * @return array|string The escaped string or array of escaped strings
	 */
	public static function escapestringRecursive(array|string $var): array|string
	{
		if (!\is_array($var)) {
			return Db::$db->escape_string($var);
		}

		// Reindex the array with slashes.
		$new_var = [];

		// Escape every element, even the keys!
		foreach ($var as $k => $v) {
			$new_var[Db::$db->escape_string($k)] = self::escapestringRecursive($v);
		}

		return $new_var;
	}

	/**
	 * Recursively removes database string escaping in all elements of an array.
	 *
	 * Affects both keys and values of arrays.
	 *
	 * @param array|string $var The string or array of strings to unescape
	 * @return array|string The unescaped string or array of unescaped strings
	 */
	public static function unescapestringRecursive(array|string $var): array|string
	{
		if (!\is_array($var)) {
			return Db::$db->unescape_string($var);
		}

		// Reindex the array without slashes, this time.
		$new_var = [];

		// Unescape every element, even the keys!
		foreach ($var as $k => $v) {
			$new_var[Db::$db->unescape_string($k)] = self::unescapestringRecursive($v);
		}

		return $new_var;
	}

	/**
	 * Truncates the leaf nodes of an array so that their cumulative byte length
	 * fits within a specified maximum.
	 *
	 * The array's keys are not considered when calculating the total length.
	 *
	 * @param array $array The array to truncate.
	 * @param int $max_length The upperbound on the length.
	 * @return array The truncated array.
	 */
	public static function truncateArray(array $array, int $max_length = 1900): array
	{
		$num_elements = 0;

		array_walk_recursive(
			$array,
			function ($value) use (&$num_elements) {
				$num_elements++;
			},
		);

		$temp = $array;
		$current_length = self::arrayLength($array);
		$param_length = floor($current_length / $num_elements);

		while ($current_length > $max_length) {
			$temp = $array;

			array_walk_recursive(
				$temp,
				function (&$value) use ($param_length) {
					$value = self::truncate(\strval($value), (int) $param_length);
				},
			);

			$current_length = self::arrayLength($temp);
			$param_length--;
		}

		$array = $temp;

		return $array;
	}

	/**
	 * Gets the total byte length of all leaf nodes in an array.
	 *
	 * @param array $array The array.
	 * @return int Total byte length of all leaf nodes in an array.
	 */
	public static function arrayLength(array $array): int
	{
		$length = 0;

		array_walk_recursive(
			$array,
			function ($value, $key) use (&$length) {
				$length += \strlen((string) $value);
			},
		);

		return $length;
	}

	/**
	 * Wrapper function for json_decode() with error handling.
	 *
	 * @param string $json The string to decode.
	 * @param ?bool $associative Whether to force JSON objects to be returned as
	 *    associative arrays. SMF nearly always wants this to be true, but for
	 *    the sake of consistency with json_decode(), the default is null.
	 * @param int $depth Maximum nesting depth of the structure being decoded.
	 *    The value must be greater than 0, and less than or equal to 2147483647.
	 * @param int $flags Bitmask of JSON_BIGINT_AS_STRING, JSON_INVALID_UTF8_IGNORE,
	 *     JSON_INVALID_UTF8_SUBSTITUTE, JSON_OBJECT_AS_ARRAY, JSON_THROW_ON_ERROR
	 * @param bool $should_log Whether to log errors. Default: true.
	 * @return mixed The decoded data.
	 */
	public static function jsonDecode(string $json, ?bool $associative = null, int $depth = 512, int $flags = 0, bool $should_log = true): mixed
	{
		// Come on...
		if (empty($json)) {
			return null;
		}

		// We do this to align with PHP's default when the JSON_THROW_ON_ERROR flag is specified
		try {
			$return_value = json_decode($json, $associative, $depth, $flags);
		} catch (\Exception $excepection) {
			if (($flags & JSON_THROW_ON_ERROR) == JSON_THROW_ON_ERROR) {
				throw $excepection;
			}
		}

		// Use this instead of json_last_error_msg() so that we can translate
		// the error messages for the admin.
		switch (json_last_error()) {
			case JSON_ERROR_NONE:
				$json_error = false;
				break;

			case JSON_ERROR_DEPTH:
				$json_error = 'JSON_ERROR_DEPTH';
				break;

			case JSON_ERROR_STATE_MISMATCH:
				$json_error = 'JSON_ERROR_STATE_MISMATCH';
				break;

			case JSON_ERROR_CTRL_CHAR:
				$json_error = 'JSON_ERROR_CTRL_CHAR';
				break;

			case JSON_ERROR_SYNTAX:
				$json_error = 'JSON_ERROR_SYNTAX';
				break;

			case JSON_ERROR_UTF8:
				$json_error = 'JSON_ERROR_UTF8';
				break;

			default:
				$json_error = 'unknown';
				break;
		}

		// Something went wrong!
		if (!empty($json_error) && $should_log) {
			// Being a wrapper means we lost our smf_error_handler() privileges :(
			$json_debug = debug_backtrace();
			$json_debug = $json_debug[0];

			if (!empty($json_debug)) {
				ErrorHandler::log(Lang::getTxt('json_' . $json_error, file: 'Errors'), 'critical', $json_debug['file'], $json_debug['line']);
			} else {
				ErrorHandler::log(Lang::getTxt('json_' . $json_error, file: 'Errors'), 'critical');
			}

			// Null should be returned in all cases where json can not be decoded.
			return null;
		}

		return $return_value;
	}

	/**
	 * Wrapper function for json_encode().
	 *
	 * This method exists merely to complement Utils::jsonDecode() for the sake
	 * of completeness. Calling this method is functionally identical to calling
	 * json_encode() directly.
	 *
	 * @param mixed $value The value to encode.
	 * @param int $flags Bitmask of flags for json_encode(). Default: 0.
	 * @param int $depth Maximum depth. Default: 512.
	 * @return string|false The decoded data.
	 */
	public static function jsonEncode(mixed $value, int $flags = 0, int $depth = 512): string|false
	{
		return json_encode($value, $flags, $depth);
	}

	/**
	 * Safe serialize() replacement.
	 *
	 * - Recursive.
	 * - Outputs a strict subset of PHP's native serialized representation.
	 * - Does not serialize objects.
	 *
	 * @param mixed $value
	 * @return string
	 */
	public static function safeSerialize(mixed $value): string
	{
		// Make sure we use the byte count for strings even when strlen() is overloaded by mb_strlen()
		if (\function_exists('mb_internal_encoding')
			&& (((int) \ini_get('mbstring.func_overload')) & 2)) {
			$mb_int_enc = mb_internal_encoding();
			mb_internal_encoding('ASCII');
		}

		switch (\gettype($value)) {
			case 'NULL':
				$out = 'N;';
				break;

			case 'boolean':
				$out = 'b:' . (int) $value . ';';
				break;

			case 'integer':
				$out = 'i:' . $value . ';';
				break;

			case 'double':
				$out = 'd:' . str_replace(',', '.', $value) . ';';
				break;

			case 'string':
				$out = 's:' . \strlen($value) . ':"' . $value . '";';
				break;

			case 'array':
				// Check for nested objects or resources.
				$contains_invalid = false;

				array_walk_recursive(
					$value,
					function ($v) use (&$contains_invalid) {
						if (\is_object($v) || \is_resource($v)) {
							$contains_invalid = true;
						}
					},
				);

				if ($contains_invalid) {
					$out = false;
				} else {
					$out = '';

					foreach ($value as $k => $v) {
						$out .= self::safeSerialize($k) . self::safeSerialize($v);
					}

					$out = 'a:' . \count($value) . ':{' . $out . '}';
				}
				break;

			default:
				$out = false;
				break;
		}

		if (isset($mb_int_enc)) {
			mb_internal_encoding($mb_int_enc);
		}

		return $out;
	}

	/**
	 * Safe unserialize() replacement
	 *
	 * - Accepts a strict subset of PHP's native serialized representation.
	 * - Does not unserialize objects.
	 *
	 * @param string $str
	 * @return mixed
	 */
	public static function safeUnserialize(string $str): mixed
	{
		// Make sure we use the byte count for strings even when strlen() is overloaded by mb_strlen()
		if (\function_exists('mb_internal_encoding')
			&& (((int) \ini_get('mbstring.func_overload')) & 0x02)) {
			$mb_int_enc = mb_internal_encoding();
			mb_internal_encoding('ASCII');
		}

		// Input is not a string.
		if (empty($str) || !\is_string($str)) {
			$out = false;
		}
		// The substrings 'O:' and 'C:' are used to serialize objects.
		// If they are not present, then there are none in the serialized data.
		elseif (!str_contains($str, 'O:') && !str_contains($str, 'C:')) {
			// PHP changed how we supress warnings, but unserialize does not handle throwables.
			try {
				$old_error_reporting = error_reporting(0);
				$out = @unserialize($str, ['allowed_classes' => false]);
			} catch (\Throwable $e) {
				$out = false;
			} finally {
				error_reporting($old_error_reporting);
			}
		}
		// It looks like there might be an object in the serialized data,
		// but we won't know for sure until we check more closely.
		else {
			$stack = [];
			$expected = [];

			/*
			 * states:
			 *   0 - initial state, expecting a single value or array
			 *   1 - terminal state
			 *   2 - in array, expecting end of array or a key
			 *   3 - in array, expecting value or another array
			 */
			$state = 0;

			while ($state != 1) {
				$type = $str[0] ?? '';

				if ($type == '}') {
					$str = substr($str, 1);
				} elseif ($type == 'N' && $str[1] == ';') {
					$value = null;
					$str = substr($str, 2);
				} elseif ($type == 'b' && preg_match('/^b:([01]);/', $str, $matches)) {
					$value = $matches[1] == '1' ? true : false;
					$str = substr($str, 4);
				} elseif ($type == 'i' && preg_match('/^i:(-?[0-9]+);(.*)/s', $str, $matches)) {
					$value = (int) $matches[1];
					$str = $matches[2];
				} elseif ($type == 'd' && preg_match('/^d:(-?[0-9]+\.?[0-9]*(E[+-][0-9]+)?);(.*)/s', $str, $matches)) {
					$value = (float) $matches[1];
					$str = $matches[3];
				} elseif ($type == 's' && preg_match('/^s:([0-9]+):"(.*)/s', $str, $matches) && substr($matches[2], (int) $matches[1], 2) == '";') {
					$value = substr($matches[2], 0, (int) $matches[1]);
					$str = substr($matches[2], (int) $matches[1] + 2);
				} elseif ($type == 'a' && preg_match('/^a:([0-9]+):{(.*)/s', $str, $matches)) {
					$expectedLength = (int) $matches[1];
					$str = $matches[2];
				}
				// Object or unknown/malformed type.
				else {
					$out = false;
					break;
				}

				switch ($state) {
					// In array, expecting value or another array.
					case 3:
						if ($type == 'a') {
							$stack[] = &$list;
							$list[$key] = [];
							$list = &$list[$key];
							$expected[] = $expectedLength;
							$state = 2;
							break;
						}

						if ($type != '}') {
							$list[$key] = $value;
							$state = 2;
							break;
						}

						// Missing array value.
						$out = false;
						break 2;

					// In array, expecting end of array or a key.
					case 2:
						if ($type == '}') {
							// Array size is less than expected.
							if (\count($list) < end($expected)) {
								return false;
							}

							unset($list);
							$list = &$stack[\count($stack) - 1];
							array_pop($stack);

							// Go to terminal state if we're at the end of the root array.
							array_pop($expected);

							if (\count($expected) == 0) {
								$state = 1;
							}

							break;
						}

						if ($type == 'i' || $type == 's') {
							// Array size exceeds expected length.
							if (\count($list) >= end($expected)) {
								return false;
							}

							$key = $value;
							$state = 3;

							break;
						}

						// Illegal array index type.
						$out = false;
						break 2;

					// Expecting array or value.
					case 0:
						if ($type == 'a') {
							$data = [];
							$list = &$data;
							$expected[] = $expectedLength;
							$state = 2;
							break;
						}

						if ($type != '}') {
							$data = $value;
							$state = 1;
							break;
						}

						// Not in array.
						$out = false;
						break 2;
				}
			}

			// If there's no trailing data in input, we're good to go.
			$out = !empty($str) ? false : $data;
		}

		if (isset($mb_int_enc)) {
			mb_internal_encoding($mb_int_enc);
		}

		return $out;
	}

	/**
	 * Wrapper for random_int() that sets default values.
	 *
	 * Only exists for backward compatibility purposes.
	 *
	 * @param int $min Minimum value. Default: 0.
	 * @param int $max Maximum value. Default: PHP_INT_MAX.
	 * @return int A random integer.
	 */
	public static function randomInt(int $min = 0, int $max = PHP_INT_MAX): int
	{
		return random_int($min, $max);
	}

	/**
	 * Wrapper for random_bytes() that sets a default length.
	 *
	 * Only exists for backward compatibility purposes.
	 *
	 * @param int $length Number of bytes to return. Default: 64.
	 * @return string A string of random bytes.
	 */
	public static function randomBytes(int $length = 64): string
	{
		// Make sure length is valid
		$length = max(1, $length);

		return random_bytes($length);
	}

	/**
	 * Attempts to determine the MIME type of some data or a file.
	 *
	 * @param string $data The data to check, or the path or URL of a file to
	 *    check.
	 * @param bool $is_path If true, $data is a path or URL to a file.
	 * @return string|false A MIME type, or false if we cannot determine it.
	 */
	public static function getMimeType(string $data, bool $is_path = false): string|false
	{
		// Fileinfo extension is required.
		if (!\extension_loaded('fileinfo')) {
			ErrorHandler::log(Lang::getTxt('required_extension_missing', ['ext' => 'fileinfo'], file: 'Errors'));

			return false;
		}

		// Start with the 'empty' MIME type.
		$mime_type = 'application/x-empty';

		// Just some nice, simple data to analyze.
		if (!$is_path) {
			$mime_type = finfo_buffer(finfo_open(FILEINFO_MIME_TYPE), $data);
		}
		// A file, or maybe a URL?
		else {
			$path = $data;

			// Local file.
			if (file_exists($path)) {
				$mime_type = mime_content_type($path);
			}
			// URL.
			elseif ($data = WebFetch\WebFetchApi::fetch($path)) {
				$mime_type = finfo_buffer(finfo_open(FILEINFO_MIME_TYPE), $data);

				// SVG sometimes needs a little extra help.
				if ($mime_type === 'text/html' && strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'svg') {
					// Detection sometimes fails if the <svg> element isn't first.
					$data = preg_replace('/^([^<]|<(?!svg\b))*/i', '', $data);

					if (finfo_buffer(finfo_open(FILEINFO_MIME_TYPE), $data) == 'image/svg+xml') {
						$mime_type = 'image/svg+xml';
					}
				}
			}
		}

		return $mime_type;
	}

	/**
	 * Checks whether a file or data has the expected MIME type.
	 *
	 * @param string $data The data to check, or the path or URL of a file to
	 *    check.
	 * @param string $type_pattern A regex pattern to match the acceptable MIME
	 *    types.
	 * @param bool $is_path If true, $data is a path or URL to a file.
	 * @param string &$mime_type Will be set to the detected MIME type.
	 * @return int 1 if the detected MIME type matches the pattern, 0 if it
	 *    doesn't, or 2 if we can't check.
	 */
	public static function checkMimeType(string $data, string $type_pattern, bool $is_path = false, ?string &$mime_type = ''): int
	{
		// Get the MIME type.
		$mime_type = self::getMimeType($data, $is_path);

		// Couldn't determine it.
		if ($mime_type === false) {
			$mime_type = '';

			return 2;
		}

		// Check whether the MIME type matches expectations.
		return (int) @preg_match('~' . $type_pattern . '~', $mime_type);
	}

	/**
	 * Tries different modes to make files or directories writable.
	 *
	 * Wrapper function for PHP's chmod().
	 *
	 * @param string $path The full path of the file or directory.
	 * @param array|string|null $chmod Specify a chmod, if left blank, SMF will auto pick the writable values.
	 * @return bool Whether the file/dir exists and is now writable.
	 */
	public static function makeWritable(string $path, array|string|null $chmod = null): bool
	{
		// No file? no checks!
		if (empty($path)) {
			return false;
		}

		// Already writable?
		if (is_writable($path)) {
			return true;
		}

		// Set different modes.
		$chmod_values = !empty($chmod) ? (array) $chmod : (is_dir($path) ? [0750, 0755, 0775, 0777] : [0644, 0664, 0666]);

		foreach ($chmod_values as $val) {
			// If it's writable now, we're done.
			if (is_writable($path)) {
				return true;
			}

			@chmod($path, $val);
		}

		// Didn't work.
		return false;
	}

	/**
	 * Emits a file for download. Mostly used for attachments.
	 *
	 * @param array|\ArrayAccess $file Information about the file. Must be either an
	 *    array or an object that implements the \ArrayAccess interface.
	 * @param bool $show_thumb Whether to send the image's embedded thumbnail,
	 *    if it has one.
	 */
	public static function emitFile(\ArrayAccess|array $file, bool $show_thumb = false): void
	{
		// If headers were already sent, anything we send now will be corrupted.
		if (headers_sent()) {
			exit;
		}

		// Do we want to send an embedded thumbnail image?
		if ($show_thumb && $file instanceof Attachment && $file->embedded_thumb && \function_exists('exif_thumbnail')) {
			$thumb = [
				'content' => exif_thumbnail($file->path, $width, $height, $type),
				'filename' => $file->filename ?? null,
				'mtime' => $file->mtime ?? null,
				'disposition' => $file->disposition ?? 'attachment',
			];
			$thumb['size'] = \strlen($thumb['content']);
			$thumb['width'] = $width;
			$thumb['height'] = $height;
			$thumb['etag'] = sha1($thumb['content']);
			$thumb['mime_type'] = image_type_to_mime_type($type);
			$thumb['fileext'] = ltrim(image_type_to_extension($type), '.');

			$file = $thumb;
		}

		// We always need a file size.
		if (!isset($file['size'])) {
			if (isset($file['content'])) {
				$file['size'] = \strlen($file['content']);
			} elseif (isset($file['path']) && file_exists($file['path'])) {
				$file['size'] = filesize($file['path']);
			} else {
				exit;
			}
		}

		// The file needs some sort of name.
		if (!isset($file['filename'])) {
			$file['filename'] = hash_hmac('md5', var_export($file, true), Config::$image_proxy_secret) . '.' . ltrim($file['fileext'] ?? 'dat', '.');
		}

		// Decode any entities in the name.
		$file['filename'] = Utils::entityDecode($file['filename']);

		// Provide a plain ASCII name for the sake of old browsers.
		if (preg_match('/[\x{80}-\x{10FFFF}]/u', $file['filename'])) {
			$file['asciiname'] = Localization\AsciiTransliterator::toAscii($file['filename'], '?');

			// Replace ASCII names like ??????.jpg with something more unique.
			if (strspn($file['asciiname'], '?') === strpos($file['asciiname'], '.')) {
				$file['asciiname'] = md5($file['filename']) . substr($file['asciiname'], strpos($file['asciiname'], '.'));
			}
		} else {
			$file['asciiname'] = $file['filename'];
		}

		// Clear any output that was made before now.
		header_remove();

		while (@ob_get_level() > 0) {
			@ob_end_clean();
		}

		// Start a new output buffer.
		$output_already_compressed = @\ini_get('zlib.output_compression') > 0 || @\ini_get('output_handler') == 'ob_gzhandler';
		$ob_handler = !$output_already_compressed && !empty(Config::$modSettings['enableCompressedOutput']) ? 'ob_gzhandler' : null;
		ob_start($ob_handler);

		// Send the attachment headers.
		header('Pragma: ');
		header('Expires: ' . gmdate('D, d M Y H:i:s', ($file['expires'] ?? time() + 525600 * 60)) . ' GMT');
		header('Last-Modified: ' . gmdate('D, d M Y H:i:s', ($file['mtime'] ?? time())) . ' GMT');
		header('Accept-Ranges: bytes');
		header('Connection: close');
		header('Content-Type: ' . ($file['content_type'] ?? ($file['mime_type'] ?? 'application/octet-stream')));
		header('Content-Disposition: ' . ($file['disposition'] ?? 'attachment') . '; filename*=UTF-8\'\'' . rawurlencode($file['filename']) . '; filename="' . $file['asciiname'] . '"');

		if (isset($file['etag'])) {
			header('ETag: "' . $file['etag'] . '"');
		}

		if (strpos($file['mime_type'], 'image/svg') === 0) {
			header('content-security-policy: sandbox');
		}

		// If this has an "image extension" - but isn't actually an image - then ensure it isn't cached cause of silly IE.
		if (isset($file['mime_type'], $file['fileext']) && !str_starts_with($file['mime_type'], 'image/') && \in_array($file['fileext'], ['gif', 'jpg', 'bmp', 'png', 'jpeg', 'tiff', 'webp'])) {
			header('Cache-Control: no-cache');
		} else {
			header('Cache-Control: max-age=' . (525600 * 60) . ', private');
		}

		// Multipart and resuming support
		if (isset($_SERVER['HTTP_RANGE'])) {
			list($a, $range) = explode('=', $_SERVER['HTTP_RANGE'], 2);
			list($range) = explode(',', $range, 2);
			list($range, $range_end) = explode('-', $range);
			$range = \intval($range);
			$range_end = !$range_end ? $file['size'] - 1 : \intval($range_end);
			$length = $range_end - $range + 1;

			self::sendHttpStatus(206);
			header('Content-Length: ' . $length);
			header('Content-Range: bytes ' . $range . '-' . $range_end . '/' . $file['size']);
		} else {
			header('Content-Length: ' . $file['size']);
		}

		// Allow customizations to hook in here before we send anything to
		// modify any headers needed or to change the process of how we output.
		IntegrationHook::call('integrate_download_headers');

		// Try to buy some time...
		@set_time_limit(600);

		// For multipart/resumable downloads, send the requested chunk(s) of the file
		if (isset($_SERVER['HTTP_RANGE'])) {
			// 40 kilobytes is a good-ish amount
			$chunksize = 40 * 1024;
			$bytes_sent = 0;

			if (isset($file['content'])) {
				$offset = $range;

				while ($offset < $file['size'] && !connection_aborted() && $bytes_sent < $length) {
					$buffer = substr($file['content'], $offset, $chunksize);
					echo $buffer;
					flush();
					$bytes_sent += \strlen($buffer);
					$offset += \strlen($buffer);
				}
			} else {
				$fp = fopen($file['path'], 'rb');

				fseek($fp, $range);

				while (!feof($fp) && !connection_aborted() && $bytes_sent < $length) {
					$buffer = fread($fp, $chunksize);
					echo $buffer;
					flush();
					$bytes_sent += \strlen($buffer);
				}
				fclose($fp);
			}
		} else {
			// Since we don't do output compression for files this large...
			if (!\is_null($ob_handler) && $file['size'] > 4194304) {
				header_remove('Content-Encoding');

				while (@ob_get_level() > 0) {
					@ob_end_clean();
				}
			}

			// We were given the file content directly.
			if (isset($file['content'])) {
				echo $file['content'];
			} else {
				$fp = fopen($file['path'], 'rb');
				fpassthru($fp);
				fclose($fp);
			}
		}

		die();
	}

	/**
	 * Sends an appropriate HTTP status header based on a given status code.
	 *
	 * @param int $code The status code.
	 * @param string $status The status message. Set automatically if empty.
	 */
	public static function sendHttpStatus(int $code, string $status = ''): void
	{
		// This will fail anyways if headers have been sent.
		if (headers_sent()) {
			return;
		}

		$statuses = [
			204 => 'No Content',
			206 => 'Partial Content',
			304 => 'Not Modified',
			400 => 'Bad Request',
			403 => 'Forbidden',
			404 => 'Not Found',
			410 => 'Gone',
			500 => 'Internal Server Error',
			503 => 'Service Unavailable',
		];

		$protocol = !empty($_SERVER['SERVER_PROTOCOL']) && preg_match('~^\s*(HTTP/[12]\.\d)\s*$~i', $_SERVER['SERVER_PROTOCOL'], $matches) ? $matches[1] : 'HTTP/1.0';

		// Typically during these requests, we have cleaned the response (ob_*clean), ensure these headers exist.
		Security::frameOptionsHeader();
		Security::corsPolicyHeader();

		if (!isset($statuses[$code])) {
			header($protocol . ' 500 Internal Server Error');
		} else {
			header($protocol . ' ' . $code . ' ' . (!empty($status) ? $status : $statuses[$code]));
		}
	}

	/**
	 * Outputs a response.
	 * It assumes the data is already a string.
	 *
	 * @param string $data The data to print
	 * @param string $type The content type. Defaults to JSON.
	 * @return bool|null If $data is empty, false is returned, otherwise the response is sent and execution stopped.
	 */
	public static function serverResponse(string $data = '', string $type = 'Content-Type: application/json'): ?bool
	{
		// Defensive programming anyone?
		if (empty($data)) {
			return false;
		}

		// Don't need extra stuff...
		DebugUtils::disable();

		// Kill anything else.
		ob_end_clean();

		if (!empty(Config::$modSettings['enableCompressedOutput'])) {
			@ob_start('ob_gzhandler');
		} else {
			ob_start();
		}

		// Set the header.
		header($type);

		// Echo!
		echo $data;

		// Done.
		self::obExit(false);

		return null;
	}

	/**
	 * Make sure the browser doesn't come back and repost the form data.
	 * Should be used whenever anything is posted.
	 *
	 * @param string $setLocation The URL to redirect them to
	 * @param bool $refresh Whether to use a meta refresh instead
	 * @param bool $permanent Whether to send a 301 Moved Permanently instead of a 302 Moved Temporarily
	 */
	public static function redirectexit(string $setLocation = '', bool $refresh = false, bool $permanent = false): void
	{
		// In case we have mail to send, better do that - as obExit doesn't always quite make it...
		// @todo this relies on 'flush_mail' being only set in Mail::addToQueue itself... :\
		if (!empty(Utils::$context['flush_mail'])) {
			Mail::addToQueue(true);
		}

		if (!Url::create($setLocation)->isValid()) {
			$setLocation = Config::$scripturl . ($setLocation != '' ? '?' . $setLocation : '');
		}

		if (str_contains($setLocation, Config::$scripturl)) {
			// Keep that debug in there for template debugging!
			if (isset($_GET['debug']) && !preg_match('/[;?]debug\b/', $setLocation)) {
				$insert = (str_contains($setLocation, '?') ? ';' : '?') . 'debug';

				if (str_contains($setLocation, '#')) {
					$setLocation = str_replace('#', $insert . '#', $setLocation);
				} else {
					$setLocation .= $insert;
				}
			}

			// Rewrite as a queryless URL?
			$setLocation = QueryString::rewriteAsQueryless($setLocation);

			// The request was from ajax/xhr/other api call, append ajax to the url.
			if (!empty(Utils::$context['from_ajax'])) {
				$setLocation .= (str_contains($setLocation, '?') ? ';' : '?') . 'ajax';
			}
		}

		// Maybe integrations want to change where we are heading?
		IntegrationHook::call('integrate_redirect', [&$setLocation, &$refresh, &$permanent]);

		// Set the header.
		header('location: ' . str_replace(' ', '%20', $setLocation), true, $permanent ? 301 : 302);

		// Debugging.
		if (DebugUtils::isDebugEnabled()) {
			$_SESSION['debug_redirect'] = Db::$cache;
		}

		self::obExit(false);
	}

	/**
	 * Ends execution.  Takes care of template loading and remembering the previous URL.
	 *
	 * @param ?bool $header Whether to do the header
	 * @param ?bool $do_footer Whether to do the footer
	 * @param bool $from_index Whether we're coming from the board index
	 * @param bool $from_fatal_error Whether we're coming from a fatal error
	 */
	public static function obExit(?bool $header = null, ?bool $do_footer = null, bool $from_index = false, bool $from_fatal_error = false): void
	{
		static $header_done = false, $footer_done = false, $level = 0, $has_fatal_error = false;

		// Attempt to prevent a recursive loop.
		++$level;

		if ($level > 1 && !$from_fatal_error && !$has_fatal_error) {
			exit;
		}

		if ($from_fatal_error) {
			$has_fatal_error = true;
		}

		// Clear out the stat cache.
		Logging::trackStats();

		// If we have mail to send, send it.
		// @todo this relies on 'flush_mail' being only set in Mail::addToQueue itself... :\
		if (!empty(Utils::$context['flush_mail'])) {
			Mail::addToQueue(true);
		}

		$do_header = $header === null ? !$header_done : $header;

		if ($do_footer === null) {
			$do_footer = $do_header;
		}

		// Has the template/header been done yet?
		if ($do_header) {
			// Was the page title set last minute? Also update the HTML safe one.
			if (!empty(Utils::$context['page_title']) && empty(Utils::$context['page_title_html_safe'])) {
				if (empty(Utils::$context['current_page'])) {
					Utils::$context['page_title_html_safe'] = Utils::htmlspecialchars(html_entity_decode(Utils::$context['page_title']));
				} else {
					Utils::$context['page_title_html_safe'] = Lang::getTxt(
						'page_title_number',
						[
							'title' => Utils::htmlspecialchars(html_entity_decode(Utils::$context['page_title'])),
							'pagenum' => Utils::$context['current_page'] + 1,
						],
						file: 'General',
					);
				}
			}

			// Start up the session URL fixer.
			ob_start(QueryString::class . '::obDebug');

			// More work needed if using "queryless" URLS.
			ob_start(QueryString::class . '::rewriteAsQueryless');

			// Force the browser not to collapse tabs inside posts, etc.
			ob_start(fn($buffer) => strtr($buffer, [self::TAB_SUBSTITUTE => '<span style="white-space: pre;">' . "\t" . '</span>']));

			if (!empty(Theme::$current->settings['output_buffers']) && \is_string(Theme::$current->settings['output_buffers'])) {
				$buffers = explode(',', Theme::$current->settings['output_buffers']);
			} elseif (!empty(Theme::$current->settings['output_buffers'])) {
				$buffers = Theme::$current->settings['output_buffers'];
			} else {
				$buffers = [];
			}

			if (isset(Config::$modSettings['integrate_buffer'])) {
				$buffers = array_merge(explode(',', Config::$modSettings['integrate_buffer']), $buffers);
			}

			if (!empty($buffers)) {
				foreach ($buffers as $function) {
					$call = Utils::getCallable($function);

					// Is it valid?
					if (!empty($call)) {
						ob_start($call);
					}
				}
			}

			// Display the screen in the logical order.
			Theme::template_header();
			$header_done = true;
		}

		if ($do_footer) {
			Theme::loadSubTemplates();

			// Anything special to put out?
			if (!empty(Utils::$context['insert_after_template']) && !isset($_REQUEST['xml'])) {
				echo Utils::$context['insert_after_template'];
			}

			// Just so we don't get caught in an endless loop of errors from the footer...
			if (!$footer_done) {
				$footer_done = true;
				Theme::template_footer();

				// Add $db_show_debug = true; to Settings.php if you want to show the debugging information.
				if (
					Forum::getCurrentAction()?->isSimpleAction() === false
					&& !(Forum::getCurrentAction()?->getOutputType() instanceof OutputTypes\Xml)
					&& !isset($_REQUEST['xml'])
				) {
					Debug\DebugUtils::displayDebug();
				}
			}
		}

		// Remember this URL in case someone doesn't like sending HTTP_REFERER.
		if (
			isset($_SERVER['REQUEST_URL'])
			&& (
				Forum::getCurrentAction()?->canBeLogged() === true
				|| (
					Forum::getCurrentAction() === null
					&& !QueryString::isFilteredRequest(Forum::$unlogged_actions, 'action')
					&& !isset($_REQUEST['xml'])
				)
			)
		) {
			$_SESSION['old_url'] = $_SERVER['REQUEST_URL'];
		}

		// For session check verification.... don't switch browsers...
		$_SESSION['USER_AGENT'] = empty($_SERVER['HTTP_USER_AGENT']) ? '' : $_SERVER['HTTP_USER_AGENT'];

		// Hand off the output to the portal, etc. we're integrated with.
		IntegrationHook::call('integrate_exit', [$do_footer]);

		// Don't exit if we're coming from index.php; that will pass through normally.
		if (!$from_index) {
			exit;
		}
	}

	/**
	 * Parses the given input to determine if is a callable entity or can be
	 * turned into one, and then returns either a callable or false.
	 *
	 * If $input is already a callable entity, it will simply be returned.
	 * Otherwise, this method will attempt to turn it into one.
	 *
	 * Two special syntaxes can be used with string input, as follows:
	 *
	 *  - Instructions to load a specific file can be given by prepending a file
	 *    path followed by a `|` character to the $input string. This amounts to
	 *    a form of autoloading for callables that are not class-based. These
	 *    file paths support the wildcards $boarddir, $sourcedir, and $themedir.
	 *
	 *    Example: '$sourcedir/foo.php|func_name' will load ./Sources/foo.php
	 *    and then return 'func_name'.
	 *
	 *  - If a class method is specified with a "#" character appended to it, an
	 *    instance of that class will be automatically created and added to
	 *    Utils::$context['instances'], and the returned value from this method
	 *    will be a callable array that will call the specified method on that
	 *    instance. Note, however, that there is no way to pass arguments to the
	 *    class's constructor when using this syntax. For that reason, it is
	 *    usually better to construct the object directly rather than using this
	 *    syntax to do the job for you.
	 *
	 *    Example: 'SMF\Foo::methodName#' will create an instance of SMF\Foo and
	 *    then return an array containing the instantiated object and the string
	 *    'methodName'.
	 *
	 * @param string|callable $input Input to parse as a callable.
	 * @param ?bool $ignore_errors Optional. Whether to suppress errors if the
	 *    callable is invalid. If null, falls back to the current value of
	 *    Utils::$context['ignore_hook_errors']. Default: null.
	 * @return callable|false Either a valid callable or false on failure.
	 */
	public static function getCallable(string|callable $input, ?bool $ignore_errors = null): callable|false
	{
		$ignore_errors = $ignore_errors ?? !empty(Utils::$context['ignore_hook_errors']);

		if (!\is_string($input)) {
			return \is_callable($input) ? $input : false;
		}

		// Sanitize and trim the input.
		$input = Utils::htmlspecialchars(Utils::htmlTrim($input));

		// Attempt to load a file, if applicable.
		$input = self::loadFile($input);

		// Abort if file loading fails.
		if (empty($input)) {
			return false;
		}

		// Process static or instance method callables.
		if (str_contains($input, '::')) {
			list($class, $method) = explode('::', $input);

			// Handle instance creation for methods with "#".
			if (str_contains($method, '#')) {
				if (!isset(Utils::$context['instances'])) {
					Utils::$context['instances'] = [];
				}

				// Remove the "#" and ensure an instance exists.
				$method = str_replace('#', '', $method);

				if (empty(Utils::$context['instances'][$class]) || !(Utils::$context['instances'][$class] instanceof $class)) {
					Utils::$context['instances'][$class] = new $class();

					// Optionally track instance creation for debugging.
					if (DebugUtils::isDebugEnabled()) {
						DebugUtils::addDebugSource(
							lang_key: 'instances',
							key: $class,
							value: $class,
						);
					}
				}

				$callable = [Utils::$context['instances'][$class], $method];
			} else {
				// Static method reference.
				$callable = [$class, $method];
			}
		} else {
			// Treat as a plain function.
			$callable = $input;
		}

		// Validate the callable.
		if (!\is_callable($callable, false, $callable_name)) {
			if ($ignore_errors) {
				return false;
			}

			// Log error for invalid callables.
			ErrorHandler::log(Lang::getTxt('sub_action_fail', [$callable_name], file: 'Errors'), 'general');

			return false;
		}

		return $callable;
	}

	/**
	 * Rewrites a version string in "PHP standardized" format.
	 *
	 * - Converts the string to lowercase.
	 * - Removes any non-digits at the start of the string.
	 * - Inserts dots (i.e. `.`) between digits and non-digits.
	 * - Replaces non-alphanumeric characters with dots.
	 * - Ensures runs of dots are collapsed into a single dot.
	 *
	 * @param string $version The version string
	 * @return string "PHP standardized" version string.
	 */
	public static function standardizeVersionString(string $version): string
	{
		return preg_replace(
			[
				'/^\D+|[^0-9a-z]+$/',
				'/(\d)(\D)/',
				'/(\D)(\d)/',
				'/[^0-9a-z]+/',
			],
			[
				'',
				'$1.$2',
				'$1.$2',
				'.',
			],
			strtolower($version),
		);
	}

	/*************************
	 * Internal static methods
	 *************************/

	/**
	 * Helper method for Utils::getCallable().
	 *
	 * Receives a string and tries to figure it out if it contains info to load
	 * a file.
	 *
	 * Checks for a '|' symbol and tries to load a file with the info given.
	 *
	 * The string should be formatted as follows: 'path/to/file.php|whatever'.
	 *
	 * You can use the following wildcards in the path:
	 *  - $boarddir
	 *  - $sourcedir
	 *  - $themedir (only works if SMF\Theme has already been initialized)
	 *
	 * @param string $string The string containing a valid format.
	 * @return string|false The given string with the pipe and file info removed
	 *    or false if the file couldn't be loaded.
	 */
	final protected static function loadFile(string $string): string|false
	{
		if (empty($string)) {
			return false;
		}

		if (str_contains($string, '|')) {
			list($file, $string) = explode('|', $string);

			$path = strtr($file, [
				'$boarddir' => Config::$boarddir,
				'$sourcedir' => Config::$sourcedir,
			]);

			if (str_contains($path, '$themedir') && class_exists(Theme::class, false) && !empty(Theme::$current->settings['theme_dir'])) {
				$path = strtr($path, [
					'$themedir' => Theme::$current->settings['theme_dir'],
				]);
			}

			// Load the file if it can be loaded.
			if (is_file($path)) {
				require_once Sapi::canonicalPath($path);
			}
			// No? Try a fallback to Config::$sourcedir.
			else {
				$path = Config::$sourcedir . '/' . $file;

				if (is_file($path)) {
					require_once Sapi::canonicalPath($path);
				}
				// Sorry, can't do much for you at this point.
				elseif (empty(Utils::$context['uninstalling'])) {
					ErrorHandler::log(Lang::getTxt('hook_fail_loading_file', [$path], file: 'Errors'), 'general');

					// File couldn't be loaded.
					return false;
				}
			}
		}

		return $string;
	}
}

// Export properties to global namespace for backward compatibility.
if (\is_callable([Utils::class, 'exportStatic'])) {
	Utils::exportStatic();
}
