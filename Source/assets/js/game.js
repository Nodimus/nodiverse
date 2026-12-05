var images = ["city1.jpg", "city2.jpg", "city3.jpg", "city4.jpg", "city5.jpg", "city6.jpg", "city7.jpg", "city8.jpg", "city9.jpg", "city10.jpg", "city11.jpg", "city12.jpg", "city13.jpg", "city14.jpg"];
var randnumb = Math.floor(Math.random() * images.length);

$(function () {
    $("#indbgr").css("background-image", "url(assets/img/" + images[randnumb] + ")");
    setInterval(function () {
		randnumb = Math.floor(Math.random() * images.length);

        $("#indbgr").css("background-image", "url(assets/img/" + images[randnumb] + ")");
                
    }, 8500);
});

window.onerror = function(message, url, lineNumber) {  
    return true;
};

$(document).ready(function() {
    $(window).scroll(function() {
        if ($(this).scrollTop() > 50) {
            $('.go-top').fadeIn();
        } else {
            $('.go-top').fadeOut();
        }
    });

    $('.go-top').click(function() {
        $('#back-to-top').tooltip('hide');
        $('body,html').animate({
            scrollTop: 0
        }, 800);
        return false;
    });

    $('.go-top').tooltip('show');

    $('[data-toggle="tooltip"]').tooltip();
    
    $('.carousel').carousel({
        wrap: false
    });
    
});

function googleTranslateElementInit() {
	new google.translate.TranslateElement({
		pageLanguage: 'en',
		layout: google.translate.TranslateElement.InlineLayout.HORIZONTAL,
		autoDisplay: false
	}, 'google_translate_element');
	
	syncCustomDropdownWithGoogle();
	
	disableGoogleHoverAndPopups();
}

function disableGoogleHoverAndPopups() {
	var htmlObserver = new MutationObserver(function(mutations) {
		mutations.forEach(function(mutation) {
			if (document.documentElement.style.top !== "0px" && document.documentElement.style.top !== "") {
				document.documentElement.style.setProperty('top', '0px', 'important');
				document.documentElement.style.setProperty('position', 'static', 'important');
				document.documentElement.style.setProperty('height', 'auto', 'important');
			}
			if (document.body && (document.body.style.top !== "0px" || document.body.style.position !== "static")) {
				document.body.style.setProperty('top', '0px', 'important');
				document.body.style.setProperty('position', 'static', 'important');
			}
		});
	});
	
	htmlObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['style', 'class'] });
	if (document.body) {
		htmlObserver.observe(document.body, { attributes: true, attributeFilter: ['style'] });
	}

	var style = document.createElement('style');
	style.innerHTML = `
		html, body { 
			top: 0px !important; 
			position: static !important; 
			height: auto !important; 
		}
		.goog-te-banner-frame, 
		.goog-te-banner, 
		.goog-window-widget, 
		.goog-te-balloon-frame, 
		#\\:1\\.container, 
		iframe[id*="te-banner"],
		.skiptranslate:not(.custom-lang-dropdown) { 
			display: none !important; 
			visibility: hidden !important; 
			opacity: 0 !important; 
			height: 0 !important; 
			width: 0 !important;
			max-height: 0 !important;
			overflow: hidden !important;
		}
		.goog-text-highlight, font { 
			background-color: transparent !important; 
			box-shadow: none !important; 
			pointer-events: none !important; 
		}
	`;
	document.head.appendChild(style);
}

function syncCustomDropdownWithGoogle() {
	var checkInterval = setInterval(function() {
		var googleSelect = document.querySelector('select.goog-te-combo');
		if (googleSelect) {
			clearInterval(checkInterval);

			document.querySelectorAll('.custom-lang-dropdown .dropdown-item').forEach(function(item) {
				item.addEventListener('click', function(e) {
					e.preventDefault();
					var langCode = this.getAttribute('data-lang');
					var flag = this.getAttribute('data-flag');
					var text = this.innerText.replace(flag, '').trim();

					googleSelect.value = langCode;
					googleSelect.dispatchEvent(new Event('change'));

					document.getElementById('current-lang-flag').innerText = flag;
					document.getElementById('current-lang-text').innerText = text;
				});
			});

			var currentGoogleLang = googleSelect.value;
			if (currentGoogleLang) {
				var activeItem = document.querySelector('.custom-lang-dropdown .dropdown-item[data-lang="' + currentGoogleLang + '"]');
				if (activeItem) {
					var flag = activeItem.getAttribute('data-flag');
					var text = activeItem.innerText.replace(flag, '').trim();
					
					document.getElementById('current-lang-flag').innerText = flag;
					document.getElementById('current-lang-text').innerText = text;
				}
			}
		}
	}, 150);
}

document.addEventListener("DOMContentLoaded", function() {
	var searchInput = document.getElementById('langSearchInput');
	if (searchInput) {
		searchInput.addEventListener('input', function() {
			var filter = this.value.toLowerCase();
			var items = document.querySelectorAll('.custom-lang-dropdown .dropdown-item');
			
			items.forEach(function(item) {
				var text = item.innerText.toLowerCase();
				if (text.includes(filter)) {
					item.style.setProperty('display', 'flex', 'important');
				} else {
					item.style.setProperty('display', 'none', 'important');
				}
			});
		});

		searchInput.addEventListener('click', function(e) {
			e.stopPropagation();
		});
	}
});