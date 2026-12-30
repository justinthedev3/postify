document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('live-search-input');
    const resultsContainer = document.getElementById('search-results-container');
    let debounceTimer;

    if (!searchInput || !resultsContainer) return;

    searchInput.addEventListener('input', function() {
        const query = this.value.trim();

        // Clear previous timer
        clearTimeout(debounceTimer);

        if (query.length < 2) {
            resultsContainer.style.display = 'none';
            return;
        }

        // Set a new timer to avoid sending too many requests
        debounceTimer = setTimeout(() => {
            fetch(`api/search_handler.php?query=${encodeURIComponent(query)}`)
                .then(response => response.json())
                .then(data => {
                    resultsContainer.innerHTML = ''; // Clear previous results
                    
                    if (data.length > 0) {
                        data.forEach(item => {
                            const resultEl = document.createElement('a');
                            resultEl.href = `watch.php?id=${item.content_id}`;
                            resultEl.className = 'search-result-item';

                            // Choose an icon based on content type
                            let iconClass = 'fa-solid fa-file-lines'; // Default for Post
                            if (item.type === 'Video') iconClass = 'fa-solid fa-clapperboard';
                            if (item.type === 'Image') iconClass = 'fa-solid fa-image';

                            resultEl.innerHTML = `
                                <i class="icon ${iconClass}"></i>
                                <div>
                                    <span class="title">${item.title}</span>
                                    <span class="creator">by ${item.fName} ${item.lName}</span>
                                </div>`;
                            resultsContainer.appendChild(resultEl);
                        });
                        resultsContainer.style.display = 'block';
                    } else {
                        const noResultEl = document.createElement('div');
                        noResultEl.className = 'search-result-item';
                        noResultEl.innerHTML = '<span>No results found.</span>';
                        resultsContainer.appendChild(noResultEl);
                        resultsContainer.style.display = 'block';
                    }
                })
                .catch(error => console.error('Live search error:', error));
        }, 300); // 300ms debounce delay
    });

    // Hide results when clicking outside the search bar
    document.addEventListener('click', function(e) {
        if (!searchInput.contains(e.target)) {
            resultsContainer.style.display = 'none';
        }
    });
});