$(function() {
	$('ul.dropmenu, ul.quickbuttons').superfish({delay : 250, speed: 100, sensitivity : 8, interval : 50, timeout : 1});

	// tooltips
	$('.preview').SMFtooltip();

	// find all nested linked images and turn off the border
	$('a.bbc_link img').parent().css('border', '0');
});

// Toggles the element height and width styles of an image.
function smc_toggleImageDimensions()
{
	var oImages = document.getElementsByTagName('IMG');
	for (oImage in oImages)
	{
		// Not a resized image? Skip it.
		if (oImages[oImage].className == undefined || oImages[oImage].className.indexOf('bbc_img resized') == -1)
			continue;

		oImages[oImage].addEventListener('click', function()
		{
			this.classList.toggle('original_size');
		});
	}
}

// Add a load event for the function above.
window.addEventListener("load", smc_toggleImageDimensions);

// Adds a button to a certain button strip.
function smf_addButton(sButtonStripId, bUseImage, oOptions)
{
	var oButtonStrip = document.getElementById(sButtonStripId);
	var oNewButton = document.createElement("a");
	oNewButton.href = oOptions.sUrl;
	oNewButton.textContent = oOptions.sText;
	oNewButton.className = 'button';

	if (oOptions.sId)
		oNewButton.id = oOptions.sId;

	if (oOptions.aEvents)
		oOptions.aEvents.forEach(function (e)
		{
			oNewButton.addEventListener(e[0], e[1]);
		});
	oButtonStrip.appendChild(oNewButton);

	return oNewButton;
}
// Keep the main menu on one row. Whatever does not fit goes under "More".
function smf_fitMenu()
{
	document.querySelectorAll('.menu_nav').forEach(function (menu)
	{
		const more = menu.querySelector(':scope > .menu_more');

		if (!more)
			return;

		const list = more.querySelector('ul');

		// Put everything back first, then see what has to move.
		while (list.firstElementChild)
			menu.insertBefore(list.firstElementChild, more);

		more.hidden = true;

		// A theme may stack the menu. Then there is always room.
		if (getComputedStyle(menu).flexDirection !== 'row')
			return;

		const items = Array.from(menu.children).filter((item) => item !== more);
		const room = menu.clientWidth - 8;
		const widths = items.map((item) => item.offsetWidth);
		let used = widths.reduce((a, b) => a + b, 0);

		if (used <= room)
			return;

		more.hidden = false;
		used += more.offsetWidth;

		// The page you are on stays in view, and so does the first item.
		for (let i = items.length - 1; i > 0 && used > room; i--)
		{
			if (items[i].querySelector(':scope > a.active') && i > 1)
				continue;

			used -= widths[i];
			list.prepend(items[i]);
		}
	});
}

document.addEventListener('DOMContentLoaded', function ()
{
	smf_fitMenu();
	window.addEventListener('resize', smf_fitMenu);

	if (document.fonts)
		document.fonts.ready.then(smf_fitMenu);

	document.addEventListener('click', function (e)
	{
		const button = e.target.closest('.menu_more > button');

		document.querySelectorAll('.menu_more').forEach(function (more)
		{
			const open = button && more.contains(button) && !more.classList.contains('open');
			more.classList.toggle('open', open);
			more.querySelector('button').setAttribute('aria-expanded', open ? 'true' : 'false');
		});
	});

	// The side menu used by admin, moderation, profiles and messages.
	document.querySelectorAll('.side_toggle').forEach(function (button)
	{
		button.addEventListener('click', function ()
		{
			button.setAttribute('aria-expanded', button.parentNode.classList.toggle('open') ? 'true' : 'false');
		});
	});

	// Where that menu goes. Saved as the member's own choice, then shown right away.
	document.querySelectorAll('.menu_switch a').forEach(function (button)
	{
		button.addEventListener('click', function (event)
		{
			event.preventDefault();

			if (button.getAttribute('aria-pressed') === 'true')
				return;

			fetch(smf_prepareScriptUrl(smf_scripturl) + 'action=jsoption;var=menu_position;val=' + button.dataset.position + ';th=1;' + smf_session_var + '=' + smf_session_id, {credentials: 'same-origin'}).then(function (response)
			{
				// If it could not be saved, use the page in the profile instead.
				if (response.ok)
					location.reload();
				else
					location.href = button.href;
			});
		});
	});
});
