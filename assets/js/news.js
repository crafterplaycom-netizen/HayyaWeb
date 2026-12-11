// API Configuration (loaded from api-config.php)
const API_PROXY = window.API_PROXY || 'api_proxy.php';
const IMG_BASE_URL = window.IMG_BASE_URL;

// DOM Elements
const trendingContainer = document.getElementById('trending-news-container');
const tickerContainer = document.getElementById('news-ticker-items');

// Initialize
document.addEventListener('DOMContentLoaded', () => {
    fetchNews();
});




// API Interaction
async function fetchNews() {
    try {
        const url = `${API_PROXY}?action=news&limit=22`;
        const response = await fetch(url);
        const data = await response.json();

        if (data.status && data.data) {
            renderNews(data.data);
            renderTicker(data.data);
        } else {
            showError();
        }
    } catch (error) {
        console.error('Error fetching news:', error);
        showError();
    }
}


// Rendering - تحديث البيانات فقط بدون إنشاء HTML
function renderNews(news) {
    if (!news || news.length === 0) {
        showEmptyState();
        return;
    }

    // 1. تحديث الخبر الرئيسي
    const mainNews = news[0];
    const mainCard = document.getElementById('main-featured-card');
    if (mainCard) {
        mainCard.classList.remove('skeleton');

        // إنشاء صورة إذا لم تكن موجودة
        let mainImg = mainCard.querySelector('img');
        if (!mainImg) {
            mainImg = document.createElement('img');
            mainCard.insertBefore(mainImg, mainCard.firstChild);
        }

        // استخدام التحميل الكسول
        mainImg.dataset.src = getImageUrl(mainNews.image);
        mainImg.src = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';
        mainImg.alt = mainNews.title;
        mainImg.classList.add('lazy');
        mainImg.onerror = () => {
            mainImg.src = 'https://via.placeholder.com/800x500';
            mainImg.classList.remove('lazy');
        };

        mainCard.onclick = () => window.location.href = window.generateNewsSlug(mainNews);

        const overlay = mainCard.querySelector('.featured-overlay');
        overlay.innerHTML = `
            <span class="featured-tag">أهم الأخبار</span>
            <h2 class="featured-title" id="main-title">${mainNews.title}</h2>
            <div class="featured-meta">
                <span><i class="fa-regular fa-clock"></i> <span>${formatTimeAgo(mainNews.created_at)}</span></span>
                <span><i class="fa-regular fa-user"></i> <span>${window.APP_NAME || 'هيا شوت'}</span></span>
            </div>
        `;
    }

    // 2. تحديث البطاقات الجانبية الثلاث
    const sideNews = news.slice(1, 4);

    sideNews.forEach((n, index) => {
        const cardNum = index + 1;
        const card = document.getElementById(`side-card-${cardNum}`);
        if (!card) return;

        // إزالة السكيلتون من الحاويات الرئيسية
        card.querySelectorAll('.skeleton').forEach(el => el.classList.remove('skeleton'));

        // صورة البطاقة
        const imgContainer = card.querySelector('.news-card-mini__image');
        imgContainer.innerHTML = `<img class="lazy" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" data-src="${getImageUrl(n.image)}" alt="${n.title}" onerror="this.src='https://via.placeholder.com/180x140'">`;

        // محتوى الميتا
        const metaContainer = card.querySelector('.news-card-mini__meta');
        metaContainer.innerHTML = `
            <img src="${window.SITE_LOGO || 'assets/images/logo-font.png'}?v=${Date.now()}" alt="Logo" class="news-card-mini__logo">
            <span class="news-card-mini__source">${window.APP_NAME || 'هيا شوت'}</span>
            <span class="news-card-mini__separator">•</span>
            <span class="news-card-mini__time">${formatTimeAgo(n.created_at)}</span>
        `;

        // العنوان والوصف
        const contentContainer = card.querySelector('.news-card-mini__content');
        const desc = n.body ? stripHtml(n.body).substring(0, 150) : '';

        contentContainer.querySelector('h3').textContent = n.title;
        contentContainer.querySelector('h3').classList.remove('skeleton-title');

        // تنظيف الوصف (السكيلتون كان له سطرين)
        contentContainer.querySelectorAll('p').forEach((p, i) => {
            if (i === 0) {
                p.textContent = desc;
                p.classList.remove('skeleton-text');
            } else {
                p.remove(); // إزالة أسطر السكيلتون الإضافية
            }
        });

        card.onclick = () => window.location.href = window.generateNewsSlug(n);
    });

    // 3. قسم الأخبار الرائجة (Rest of news)
    const trendingNews = news.slice(4);
    if (trendingNews.length > 0) {
        trendingContainer.style.display = 'grid'; // إعادة التخطيط لشبكة
        trendingContainer.innerHTML = trendingNews.map(n => `
            <article class="news-card-mini trending-card-mobile" onclick="window.location.href='${window.generateNewsSlug(n)}'">
                <div class="news-card-mini__image">
                    <img class="lazy" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" data-src="${getImageUrl(n.image)}" alt="${n.title}" onerror="this.src='assets/images/dark.webp'">
                </div>
                <div class="news-card-mini__content">
                    <div class="news-card-mini__meta">
                        <img src="${window.SITE_LOGO || 'assets/images/logo-font.png'}?v=${Date.now()}" alt="Logo" class="news-card-mini__logo">
                        <span class="news-card-mini__source">${window.APP_NAME || 'هيا شوت'}</span>
                        <span class="news-card-mini__separator">•</span>
                        <span class="news-card-mini__time">${formatTimeAgo(n.created_at)}</span>
                    </div>
                    <h3 class="news-card-mini__title">${n.title}</h3>
                    <p class="news-card-mini__desc">${n.body ? stripHtml(n.body).substring(0, 120) + '...' : ''}</p>
                </div>
            </article>
        `).join('');
    } else {
        // عرض حالة فارغة لقسم الأخبار الرائجة فقط
        trendingContainer.innerHTML = getEmptyStateHTML('لا توجد أخبار رائجة حالياً', 'لم يتم نشر أية أخبار إضافية في هذا القسم بعد.', false);
        trendingContainer.style.display = 'block'; // لضمان تمركز الرسالة
    }

    // Initialize lazy loading
    if (typeof observeImages === 'function') {
        observeImages();
    }
}

function getEmptyStateHTML(title, desc, showBtn = true) {
    return `
        <div class="empty-news-state">
            <i class="fa-solid fa-newspaper"></i>
            <h3>${title}</h3>
            <p>${desc}</p>
            ${showBtn ? '<a href="home" class="btn-home">العودة للرئيسية</a>' : ''}
        </div>
    `;
}

function showEmptyState() {
    const tickerTop = document.querySelector('.news-ticker-top');
    if (tickerTop) tickerTop.style.display = 'none';

    const featuredSection = document.querySelector('.featured-news-section');
    if (featuredSection) featuredSection.style.display = 'none';

    const trendingSection = document.querySelector('.trending-section');
    if (trendingSection) {
        trendingSection.innerHTML = getEmptyStateHTML('لا توجد أخبار حالياً', 'لم يتم نشر أي أخبار في هذا القسم بعد. يرجى العودة لاحقاً للمزيد من التحديثات.');
    }
}

function renderTicker(news) {
    const tickerTop = document.querySelector('.news-ticker-top');
    if (!news || news.length < 3) {
        if (tickerTop) tickerTop.style.display = 'none';
        return;
    }

    if (tickerTop) tickerTop.style.display = 'block';

    const tickerHtml = news.slice(0, 10).map(n => `
        <a href="${window.generateNewsSlug(n)}" class="ticker-item-link"><span>${n.title}</span></a>
    `).join('');

    // Duplicate content for seamless loop
    tickerContainer.innerHTML = tickerHtml + tickerHtml;
}

// Helpers

// XSS Protection: Escape HTML entities
function escapeHtml(text) {
    if (!text) return '';
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return String(text).replace(/[&<>"']/g, m => map[m]);
}

// تنظيف النص من وسوم HTML
function stripHtml(html) {
    if (!html) return '';
    const tempDiv = document.createElement('div');
    tempDiv.innerHTML = html;
    let text = tempDiv.textContent || tempDiv.innerText || '';
    return text.replace(/\s+/g, ' ').trim();
}

function getImageUrl(url) {
    if (!url) return 'assets/images/dark.webp';
    if (url.startsWith('http')) return url;
    const cleanUrl = url.startsWith('/') ? url.substring(1) : url;
    return IMG_BASE_URL + cleanUrl;
}

function formatTimeAgo(dateString) {
    if (!dateString) return 'منذ وقت قصير';
    const date = new Date(dateString);
    const now = new Date();
    const diffInSeconds = Math.floor((now - date) / 1000);

    if (diffInSeconds < 60) return 'الآن';
    if (diffInSeconds < 3600) return `منذ ${Math.floor(diffInSeconds / 60)} دقيقة`;
    if (diffInSeconds < 86400) return `منذ ${Math.floor(diffInSeconds / 3600)} ساعة`;
    if (diffInSeconds < 604800) return `منذ ${Math.floor(diffInSeconds / 86400)} يوم`;

    return date.toLocaleDateString('ar-EG');
}

// Lazy Loading Implementation
function observeImages() {
    const images = document.querySelectorAll('img.lazy');

    if ('IntersectionObserver' in window) {
        const imageObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    // تأكد من وجود data-src قبل التبديل
                    if (img.dataset.src) {
                        img.src = img.dataset.src;
                        img.classList.remove('lazy');
                        img.classList.add('loaded'); // للتأثيرات البصرية إذا لزم الأمر
                        observer.unobserve(img);
                    }
                }
            });
        }, {
            rootMargin: '200px 0px', // تحميل قبل الوصول بـ 200 بكسل
            threshold: 0.1
        });

        images.forEach(img => imageObserver.observe(img));
    } else {
        // Fallback for older browsers
        images.forEach(img => {
            if (img.dataset.src) {
                img.src = img.dataset.src;
                img.classList.remove('lazy');
            }
        });
    }
}
