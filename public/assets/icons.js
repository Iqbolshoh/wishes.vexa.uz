(() => {
    const svg = (inner, cls = 'ico', vb = '0 0 24 24') =>
        `<svg class="${cls}" viewBox="${vb}" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${inner}</svg>`;

    window.UI_ICONS = {
        tree: svg('<path d="M12 2 6.5 10h3.5L5 17h4.5L7 21h10l-2.5-4H19l-5-7h3.5L12 2Z"/><path d="M12 21v2"/>'),
        gamepad: svg('<line x1="6" x2="10" y1="12" y2="12"/><line x1="8" x2="8" y1="10" y2="14"/><line x1="15" x2="15.01" y1="13" y2="13"/><line x1="18" x2="18.01" y1="11" y2="11"/><rect width="20" height="12" x="2" y="6" rx="2"/>'),
        trophy: svg('<path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/>'),
        settings: svg('<path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/>'),
        share: svg('<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" x2="15.42" y1="13.51" y2="17.49"/><line x1="15.41" x2="8.59" y1="6.51" y2="10.49"/>'),
        camera: svg('<path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/>'),
        volumeOn: svg('<polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><path d="M15.54 8.46a5 5 0 0 1 0 7.07"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14"/>'),
        volumeOff: svg('<polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><line x1="22" x2="16" y1="9" y2="15"/><line x1="16" x2="22" y1="9" y2="15"/>'),
        sparkles: svg('<path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/><path d="M5 3v4"/><path d="M19 17v4"/><path d="M3 5h4"/><path d="M17 19h4"/>'),
        gift: svg('<rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13"/><path d="M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7"/><path d="M7.5 8a2.5 2.5 0 0 1 0-5A4.8 8 0 0 1 12 8a4.8 8 0 0 1 4.5-5 2.5 2.5 0 0 1 0 5"/>'),
        mail: svg('<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>'),
        check: svg('<path d="M20 6 9 17l-5-5"/>'),
        checkCircle: svg('<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>'),
        close: svg('<path d="M18 6 6 18"/><path d="m6 6 12 12"/>'),
        refresh: svg('<path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M8 16H3v5"/>'),
        play: svg('<polygon points="6 3 20 12 6 21 6 3"/>'),
        target: svg('<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/>'),
        clock: svg('<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>'),
        megaphone: svg('<path d="m3 11 18-5v12L3 14v-3z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/>'),
        send: svg('<path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/>'),
        flask: svg('<path d="M10 2v7.527a2 2 0 0 1-.211.896L4.72 20.55a1 1 0 0 0 .9 1.45h12.76a1 1 0 0 0 .9-1.45l-5.069-10.127A2 2 0 0 1 14 9.527V2"/><path d="M8.5 2h7"/><path d="M7 16h10"/>'),
        plus: svg('<path d="M5 12h14"/><path d="M12 5v14"/>'),
        trash: svg('<path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>'),
        stop: svg('<rect width="14" height="14" x="5" y="5" rx="2"/>'),
        image: svg('<rect width="18" height="18" x="3" y="3" rx="2" ry="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/>'),
        paperclip: svg('<path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48"/>'),
        userMask: svg('<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>'),
        award: svg('<circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/>'),
        bot: svg('<path d="M12 8V4H8"/><rect width="16" height="12" x="4" y="8" rx="2"/><path d="M2 14h2"/><path d="M20 14h2"/><path d="M15 13v2"/><path d="M9 13v2"/>'),
        alert: svg('<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/>'),
        save: svg('<path d="M15.2 3a2 2 0 0 1 1.4.6l3.8 3.8a2 2 0 0 1 .6 1.4V19a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z"/><path d="M17 21v-7a1 1 0 0 0-1-1H8a1 1 0 0 0-1 1v7"/><path d="M7 3v4a1 1 0 0 0 1 1h7"/>'),
        dotGreen: '<span class="status-dot green"></span>',
        dotGray: '<span class="status-dot gray"></span>',
    };

    const orn = (inner) => `<svg class="orn-svg" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg">${inner}</svg>`;

    // 12 crisp vector Christmas ornaments (no system emojis)
    window.ORNAMENT_SVGS = {
        star: orn(`
            <path d="M20 4L24.2 13.4L34.5 14.5L26.8 21.4L29 31.5L20 26.2L11 31.5L13.2 21.4L5.5 14.5L15.8 13.4L20 4Z" fill="#FACC15" stroke="#FEF08A" stroke-width="1.5"/>
            <circle cx="20" cy="19" r="3.5" fill="#FEF9C3" opacity="0.75"/>
        `),
        ball_red: orn(`
            <rect x="17" y="4" width="6" height="4" rx="1.5" fill="#FACC15"/>
            <circle cx="20" cy="22" r="13" fill="#EF4444" stroke="#FCA5A5" stroke-width="1.5"/>
            <path d="M11 20C14 23 26 23 29 20" stroke="#FEF08A" stroke-width="2" stroke-linecap="round"/>
            <ellipse cx="15" cy="16" rx="2.5" ry="4" transform="rotate(-25 15 16)" fill="#FFFFFF" opacity="0.45"/>
        `),
        ball_gold: orn(`
            <rect x="17" y="4" width="6" height="4" rx="1.5" fill="#E2E8F0"/>
            <circle cx="20" cy="22" r="13" fill="#F59E0B" stroke="#FDE047" stroke-width="1.5"/>
            <path d="M10 24L30 20" stroke="#FEF9C3" stroke-width="2" stroke-linecap="round"/>
            <ellipse cx="15" cy="16" rx="2.5" ry="4" transform="rotate(-25 15 16)" fill="#FFFFFF" opacity="0.5"/>
        `),
        ball_blue: orn(`
            <rect x="17" y="4" width="6" height="4" rx="1.5" fill="#FACC15"/>
            <circle cx="20" cy="22" r="13" fill="#3B82F6" stroke="#93C5FD" stroke-width="1.5"/>
            <path d="M12 22L20 17L28 22" stroke="#E0F2FE" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
            <ellipse cx="15" cy="16" rx="2.5" ry="4" transform="rotate(-25 15 16)" fill="#FFFFFF" opacity="0.45"/>
        `),
        bell: orn(`
            <circle cx="20" cy="7" r="2.5" fill="#EF4444"/>
            <path d="M20 9C14 9 11 14 11 21L8 27H32L29 21C29 14 26 9 20 9Z" fill="#FACC15" stroke="#FEF08A" stroke-width="1.5" stroke-linejoin="round"/>
            <circle cx="20" cy="30" r="3" fill="#EA580C"/>
            <path d="M15 16C15.5 14 17 12.5 19 12" stroke="#FFFFFF" stroke-width="1.8" stroke-linecap="round" opacity="0.6"/>
        `),
        gift: orn(`
            <rect x="7" y="14" width="26" height="20" rx="3" fill="#EF4444" stroke="#FCA5A5" stroke-width="1.2"/>
            <rect x="6" y="12" width="28" height="6" rx="2" fill="#DC2626" stroke="#FCA5A5" stroke-width="1.2"/>
            <rect x="17.5" y="12" width="5" height="22" fill="#FACC15"/>
            <path d="M20 12C17 7 12 7 13 11C13.5 12.5 17 12 20 12Z" fill="#FACC15"/>
            <path d="M20 12C23 7 28 7 27 11C26.5 12.5 23 12 20 12Z" fill="#FACC15"/>
        `),
        santa: orn(`
            <circle cx="20" cy="23" r="10" fill="#FDBA74"/>
            <path d="M10 24C10 31 14 35 20 35C26 35 30 31 30 24C26 26 14 26 10 24Z" fill="#F8FAFC"/>
            <path d="M9 19L20 6L31 19H9Z" fill="#EF4444"/>
            <rect x="8" y="17" width="24" height="4.5" rx="2.2" fill="#F8FAFC"/>
            <circle cx="20" cy="6" r="3" fill="#F8FAFC"/>
            <circle cx="16.5" cy="22.5" r="1.4" fill="#1E293B"/>
            <circle cx="23.5" cy="22.5" r="1.4" fill="#1E293B"/>
        `),
        snowman: orn(`
            <circle cx="20" cy="27" r="9" fill="#F8FAFC" stroke="#CBD5E1" stroke-width="1.2"/>
            <circle cx="20" cy="15" r="6.5" fill="#F8FAFC" stroke="#CBD5E1" stroke-width="1.2"/>
            <rect x="13" y="8.5" width="14" height="2.5" rx="1" fill="#1E293B"/>
            <rect x="15.5" y="3.5" width="9" height="5.5" rx="1" fill="#334155"/>
            <rect x="14" y="20" width="12" height="3" rx="1.5" fill="#EF4444"/>
            <circle cx="17.8" cy="14" r="1.1" fill="#0F172A"/>
            <circle cx="22.2" cy="14" r="1.1" fill="#0F172A"/>
            <polygon points="20,15.5 25,16.5 20,17.5" fill="#F97316"/>
        `),
        candy: orn(`
            <path d="M16 33V16C16 11 20 8 24 8C27.5 8 29.5 10.5 29.5 13.5" stroke="#F8FAFC" stroke-width="6.5" stroke-linecap="round"/>
            <path d="M16 33V16C16 11 20 8 24 8C27.5 8 29.5 10.5 29.5 13.5" stroke="#EF4444" stroke-width="6.5" stroke-linecap="round" stroke-dasharray="4 5"/>
        `),
        mandarin: orn(`
            <circle cx="20" cy="23" r="11.5" fill="#F97316" stroke="#FDBA74" stroke-width="1.5"/>
            <path d="M20 11.5C20 8 23 6 26 7C25 10 22.5 11.5 20 11.5Z" fill="#22C55E"/>
            <ellipse cx="15" cy="18" rx="2" ry="3.5" transform="rotate(-25 15 18)" fill="#FFFFFF" opacity="0.35"/>
        `),
        snowflake: orn(`
            <g stroke="#BAE6FD" stroke-width="2.4" stroke-linecap="round">
                <line x1="20" y1="5" x2="20" y2="35"/>
                <line x1="7" y1="12.5" x2="33" y2="27.5"/>
                <line x1="33" y1="12.5" x2="7" y2="27.5"/>
            </g>
            <circle cx="20" cy="20" r="4" fill="#38BDF8"/>
        `),
        angel: orn(`
            <path d="M20 20L9 13C7 17 7 23 9 27L20 20Z" fill="#EF4444" stroke="#FCA5A5" stroke-width="1.2"/>
            <path d="M20 20L31 13C33 17 33 23 31 27L20 20Z" fill="#EF4444" stroke="#FCA5A5" stroke-width="1.2"/>
            <path d="M18 22L13 34" stroke="#DC2626" stroke-width="3.5" stroke-linecap="round"/>
            <path d="M22 22L27 34" stroke="#DC2626" stroke-width="3.5" stroke-linecap="round"/>
            <circle cx="20" cy="20" r="4" fill="#FACC15"/>
        `),
    };

    window.renderOrnamentIcon = (type) => window.ORNAMENT_SVGS[type] || window.ORNAMENT_SVGS.star;
})();
