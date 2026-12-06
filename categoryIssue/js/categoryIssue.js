(function () {
    'use strict';

    function placeIssueLinks() {
        document.querySelectorAll('.page_catalog_category .obj_article_summary').forEach(function (article) {
            var line = article.querySelector('.category-issue');
            if (!line) return;

            var pages = article.querySelector('.meta .pages, .pages');
            if (pages && pages.textContent.trim()) {
                pages.classList.add('category-issue-pages');
                if (line.parentElement !== pages) {
                    pages.childNodes.forEach(function (node) {
                        if (node.nodeType === 3) {
                            node.textContent = node.textContent.replace(/(\d)\s*-\s*(?=\d)/g, '$1\u2013');
                        }
                    });
                    pages.prepend(line, ' \u00b7 ');
                }
                var pagesMeta = pages.closest('.meta');
                if (pagesMeta) pagesMeta.classList.add('category-issue-meta');
                return;
            }

            var authors = article.querySelector('.meta .authors, .authors');
            if (authors) {
                if (authors.nextElementSibling !== line) authors.insertAdjacentElement('afterend', line);
                return;
            }
            var meta = article.querySelector('.meta');
            if (meta) {
                if (meta.firstElementChild !== line) meta.prepend(line);
                return;
            }
            var title = article.querySelector('.title');
            if (title && title.nextElementSibling !== line) title.insertAdjacentElement('afterend', line);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', placeIssueLinks, {once: true});
    } else {
        placeIssueLinks();
    }
}());
