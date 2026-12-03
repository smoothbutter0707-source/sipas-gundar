// Global lightweight interactive helpers for SIPAS frontend
document.addEventListener('DOMContentLoaded', () => {
    // Password visibility toggles
    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-toggle-password');
            const input = document.getElementById(targetId);
            if (!input) return;
            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';
            const eyeOpen = btn.querySelector('[data-eye-open]');
            const eyeClosed = btn.querySelector('[data-eye-closed]');
            if (eyeOpen && eyeClosed) {
                eyeOpen.classList.toggle('hidden', isPassword);
                eyeClosed.classList.toggle('hidden', !isPassword);
            }
        });
    });

    // Mobile sidebar drawer
    const sidebar = document.getElementById('sipas-sidebar');
    const backdrop = document.getElementById('sipas-sidebar-backdrop');
    const openBtn = document.getElementById('sipas-sidebar-open');
    const closeBtn = document.getElementById('sipas-sidebar-close');

    const toggleSidebar = (open) => {
        if (!sidebar || !backdrop) return;
        sidebar.classList.toggle('-translate-x-full', !open);
        backdrop.classList.toggle('hidden', !open);
    };

    openBtn?.addEventListener('click', () => toggleSidebar(true));
    closeBtn?.addEventListener('click', () => toggleSidebar(false));
    backdrop?.addEventListener('click', () => toggleSidebar(false));

    // Role switcher popover on bottom user card
    const userTrigger = document.getElementById('sipas-user-menu-trigger');
    const userMenu = document.getElementById('sipas-user-menu');
    userTrigger?.addEventListener('click', (e) => {
        e.stopPropagation();
        userMenu?.classList.toggle('hidden');
    });
    document.addEventListener('click', (e) => {
        if (userMenu && !userMenu.contains(e.target) && !userTrigger?.contains(e.target)) {
            userMenu.classList.add('hidden');
        }
    });
});
