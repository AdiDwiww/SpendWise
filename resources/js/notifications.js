export function initNotificationsDropdown() {
    const trigger = document.querySelector('[data-notif-trigger]');
    const dropdown = document.querySelector('[data-notif-dropdown]');
    const badge = document.querySelector('[data-notif-badge]');
    const listContainer = document.querySelector('[data-notif-list]');

    if (!trigger || !dropdown) {
        return;
    }

    let loadedOnce = false;

    async function fetchRecent() {
        const url = trigger.dataset.url;
        if (!url) return;

        try {
            const response = await fetch(url, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok) return;
            const data = await response.json();

            if (badge) {
                badge.textContent = data.unread_count > 9 ? '9+' : String(data.unread_count);
                badge.classList.toggle('hidden', data.unread_count === 0);
            }

            if (listContainer) {
                if (!data.items || data.items.length === 0) {
                    listContainer.innerHTML =
                        '<div class="px-4 py-6 text-center text-xs text-neutral-500">Belum ada notifikasi baru.</div>';
                    return;
                }

                listContainer.innerHTML = data.items
                    .map(
                        (item) => `
                        <a href="${item.url}" class="block px-4 py-3 hover:bg-neutral-50 transition border-b border-neutral-100 last:border-b-0 ${item.read_at ? 'opacity-70' : 'bg-[#D4F542]/10'}">
                            <div class="flex items-start justify-between gap-2">
                                <p class="text-xs font-semibold text-neutral-900">${item.title}</p>
                                ${item.read_at ? '' : '<span class="h-2 w-2 rounded-full bg-[#111214] shrink-0 mt-1"></span>'}
                            </div>
                            <p class="text-xs text-neutral-600 mt-0.5 line-clamp-2">${item.body}</p>
                            <p class="text-[11px] text-neutral-400 mt-1">${item.time_ago || ''}</p>
                        </a>
                    `
                    )
                    .join('');
            }
        } catch {
            // Silent fallback when offline
        }
    }

    trigger.addEventListener('click', async (e) => {
        e.stopPropagation();
        const isHidden = dropdown.classList.contains('hidden');
        dropdown.classList.toggle('hidden', !isHidden);
        if (isHidden && !loadedOnce) {
            loadedOnce = true;
            await fetchRecent();
        }
    });

    document.addEventListener('click', (e) => {
        if (!dropdown.contains(e.target) && !trigger.contains(e.target)) {
            dropdown.classList.add('hidden');
        }
    });
}
