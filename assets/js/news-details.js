// API Configuration (loaded from api-config.php)
const API_PROXY = window.API_PROXY || 'api_proxy.php';
const IMG_BASE_URL = window.IMG_BASE_URL;

// DOM Elements
const tickerContainer = document.getElementById('news-ticker-items');

// Initialize
document.addEventListener('DOMContentLoaded', () => {
    const slug = window.NEWS_SLUG;
    const newsId = getNewsIdFromUrl();

    if (slug) {
        fetchNewsBySlug(slug);
    } else if (newsId) {
        fetchNewsDetails(newsId);
    } else {
        window.location.href = 'news.php';
    }
    fetchLatestNews(); // For sidebar
});

async function fetchNewsBySlug(slug) {
    if (!slug) return;

    try {
        // Fetch a large pool of news to find the matching one
        const url = `${API_PROXY}?action=news&limit=100`;
        const response = await fetch(url);
        const data = await response.json();

        if (data.status && data.data) {
            const article = data.data.find(n => window.generateNewsSlug(n) === slug);
            if (article) {
                renderArticle(article);
                return;
            }
        }

        // Final fallback: show error
        showError();
    } catch (error) {
        console.error('Error fetching news by slug:', error);
        showError();
    }
}

// URL Helper
function getNewsIdFromUrl() {
    if (window.NEWS_ID && window.NEWS_ID !== 'null') return window.NEWS_ID;
    const params = new URLSearchParams(window.location.search);
    const rawId = params.get('id') || params.get('news_id');
    return window.decryptNewsId ? window.decryptNewsId(rawId) : rawId;
}

// API Interaction
async function fetchNewsDetails(id) {
    try {
        // Assuming the API has a way to get a single news item by ID
        // If not, we fetch all and filter, but usually there's an action for single item
        const url = `${API_PROXY}?action=news_details&id=${id}`;
        const response = await fetch(url);
        const data = await response.json();

        if (data.status && data.data) {
            renderArticle(data.data);
        } else {
            // Fallback: try to find in general news list if single action fails
            fetchNewsAndFilter(id);
        }
    } catch (error) {
        console.error('Error fetching news details:', error);
        fetchNewsAndFilter(id);
    }
}

async function fetchNewsAndFilter(id) {
    try {
        const url = `${API_PROXY}?action=news&limit=50`;
        const response = await fetch(url);
        const data = await response.json();
        if (data.status && data.data) {
            const article = data.data.find(n => n.id == id);
            if (article) {
                renderArticle(article);
                renderTicker(data.data);
            } else {
                showError();
            }
        }
    } catch (e) {
        showError();
    }
}

async function fetchLatestNews() {
    try {
        const url = `${API_PROXY}?action=news&limit=5`;
        const response = await fetch(url);
        const data = await response.json();
        if (data.status && data.data) {
            renderSidebarNews(data.data);
            renderTicker(data.data);
        }
    } catch (error) {
        console.error('Error fetching latest news:', error);
    }
}

function renderArticle(article) {
    const appName = window.APP_NAME || 'هيا شوت';
    document.title = `${article.title} - ${appName}`;

    // Update Meta Description
    const metaDesc = document.querySelector('meta[name="description"]');
    if (metaDesc) {
        metaDesc.setAttribute('content', `اقرأ الخبر: ${article.title}. تغطية حصرية ومباشرة لكل أحداث الرياضة العالمية والعربية على موقع ${appName}.`);
    }

    // 1. Breadcrumb
    const bTitle = document.getElementById('breadcrumb-title');
    if (bTitle) {
        bTitle.classList.remove('skeleton', 'skeleton-text');
        bTitle.style.width = 'auto';
        bTitle.textContent = article.title;
    }

    // 2. Title and Meta
    const titleEl = document.getElementById('article-title');
    if (titleEl) {
        titleEl.classList.remove('skeleton', 'skeleton-title');
        titleEl.style.height = 'auto';
        titleEl.textContent = article.title;
    }

    const meta = document.querySelector('.article-meta');
    if (meta) {
        meta.innerHTML = `
            <div class="meta-top">
                <span class="article-tag">أخبار الرياضة</span>
                <span class="article-date"><i class="fa-regular fa-clock"></i> <span>${formatTimeAgo(article.created_at)}</span></span>
            </div>
        `;
    }

    // 3. Image
    const imgContainer = document.querySelector('.article-image');
    if (imgContainer) {
        imgContainer.classList.remove('skeleton');
        imgContainer.style.height = 'auto';
        imgContainer.innerHTML = `<img src="${getImageUrl(article.image)}" alt="${article.title}" id="article-img" onerror="this.src='assets/images/dark.webp'">`;
    }

    // 4. Body
    const bodyContainer = document.getElementById('article-body');
    if (bodyContainer) {
        bodyContainer.style.marginTop = '2rem';
        if (article.body.includes('<')) {
            bodyContainer.innerHTML = article.body;
        } else {
            bodyContainer.innerHTML = article.body.split('\n').map(p => `<p>${p}</p>`).join('');
        }
    }

    // 5. Setup Share Links
    const currentUrl = encodeURIComponent(window.location.href);
    const shareTitle = encodeURIComponent(article.title);

    const fbBtn = document.querySelector('.share-btn.fb');
    const xBtn = document.querySelector('.share-btn.x');
    const waBtn = document.querySelector('.share-btn.wa');

    if (fbBtn) {
        fbBtn.href = `https://www.facebook.com/sharer/sharer.php?u=${currentUrl}`;
        fbBtn.target = '_blank';
    }
    if (xBtn) {
        xBtn.href = `https://twitter.com/intent/tweet?text=${shareTitle}&url=${currentUrl}`;
        xBtn.target = '_blank';
    }
    if (waBtn) {
        waBtn.href = `https://api.whatsapp.com/send?text=${shareTitle}%20${currentUrl}`;
        waBtn.target = '_blank';
    }
}

function renderSidebarNews(news) {
    const sideNews = news.slice(0, 3);
    sideNews.forEach((n, index) => {
        const cardNum = index + 1;
        const card = document.getElementById(`side-card-${cardNum}`);
        if (!card) return;

        // إزالة السكيلتون
        card.querySelectorAll('.skeleton').forEach(el => el.classList.remove('skeleton'));

        // صورة البطاقة
        const imgContainer = card.querySelector('.news-card-mini__image');
        imgContainer.innerHTML = `<img src="${getImageUrl(n.image)}" alt="${n.title}" onerror="this.src='assets/images/dark.webp'">`;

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
        const desc = n.body ? stripHtml(n.body).substring(0, 100) + '...' : '';

        const titleEl = contentContainer.querySelector('h3');
        titleEl.textContent = n.title;
        titleEl.classList.remove('skeleton-title');
        titleEl.style.height = 'auto';

        const descEl = contentContainer.querySelector('p');
        descEl.textContent = desc;
        descEl.classList.remove('skeleton-text');

        card.onclick = () => window.location.href = window.generateNewsSlug(n);
    });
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
    tickerContainer.innerHTML = tickerHtml + tickerHtml;
}

function showError() {
    document.getElementById('article-title').textContent = 'الخبر غير موجود';
    document.getElementById('article-body').innerHTML = '<p>عذراً، لم نتمكن من العثور على الخبر المطلوب.</p>';
}

// Helpers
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
