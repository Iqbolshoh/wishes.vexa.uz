(() => {
    // One stroke-based icon family (24px grid, 2px stroke, round caps) for the
    // whole UI. No system emoji anywhere in the Web App.
    const svg = (inner) =>
        `<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">${inner}</svg>`;

    window.UI_ICONS = {
        tree: svg('<path d="m17 14 3 3.3a1 1 0 0 1-.7 1.7H4.7a1 1 0 0 1-.7-1.7L7 14h-.3a1 1 0 0 1-.7-1.7L9 9h-.2A1 1 0 0 1 8 7.3L12 3l4 4.3a1 1 0 0 1-.8 1.7H15l3 3.3a1 1 0 0 1-.7 1.7H17Z"/><path d="M12 22v-3"/>'),
        gamepad: svg('<line x1="6" x2="10" y1="12" y2="12"/><line x1="8" x2="8" y1="10" y2="14"/><line x1="15" x2="15.01" y1="13" y2="13"/><line x1="18" x2="18.01" y1="11" y2="11"/><rect width="20" height="12" x="2" y="6" rx="2"/>'),
        trophy: svg('<path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/>'),
        settings: svg('<path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/>'),
        share: svg('<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" x2="15.42" y1="13.51" y2="17.49"/><line x1="15.41" x2="8.59" y1="6.51" y2="10.49"/>'),
        camera: svg('<path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/>'),
        music: svg('<path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/>'),
        volumeOn: svg('<polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><path d="M15.54 8.46a5 5 0 0 1 0 7.07"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14"/>'),
        volumeOff: svg('<polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><line x1="22" x2="16" y1="9" y2="15"/><line x1="16" x2="22" y1="9" y2="15"/>'),
        sparkles: svg('<path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/><path d="M5 3v4"/><path d="M19 17v4"/><path d="M3 5h4"/><path d="M17 19h4"/>'),
        gift: svg('<rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13"/><path d="M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7"/><path d="M7.5 8a2.5 2.5 0 0 1 0-5A4.8 8 0 0 1 12 8a4.8 8 0 0 1 4.5-5 2.5 2.5 0 0 1 0 5"/>'),
        mail: svg('<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>'),
        message: svg('<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>'),
        quote: svg('<path d="M16 3a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2 1 1 0 0 1 1 1v1a2 2 0 0 1-2 2 1 1 0 0 0-1 1v2a1 1 0 0 0 1 1 6 6 0 0 0 6-6V5a2 2 0 0 0-2-2z"/><path d="M5 3a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2 1 1 0 0 1 1 1v1a2 2 0 0 1-2 2 1 1 0 0 0-1 1v2a1 1 0 0 0 1 1 6 6 0 0 0 6-6V5a2 2 0 0 0-2-2z"/>'),
        check: svg('<path d="M20 6 9 17l-5-5"/>'),
        checkCircle: svg('<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>'),
        close: svg('<path d="M18 6 6 18"/><path d="m6 6 12 12"/>'),
        arrowLeft: svg('<path d="m12 19-7-7 7-7"/><path d="M19 12H5"/>'),
        chevronRight: svg('<path d="m9 18 6-6-6-6"/>'),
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
        power: svg('<path d="M12 2v10"/><path d="M18.4 6.6a9 9 0 1 1-12.77.04"/>'),
        image: svg('<rect width="18" height="18" x="3" y="3" rx="2" ry="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/>'),
        paperclip: svg('<path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48"/>'),
        userMask: svg('<path d="M18 11c-1.5 0-2.5.5-3 2"/><path d="M4 6a2 2 0 0 0-2 2v4a5 5 0 0 0 5 5 8 8 0 0 1 5 2 8 8 0 0 1 5-2 5 5 0 0 0 5-5V8a2 2 0 0 0-2-2h-3a8 8 0 0 0-5 2 8 8 0 0 0-5-2z"/><path d="M6 11c1.5 0 2.5.5 3 2"/>'),
        user: svg('<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>'),
        users: svg('<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>'),
        userPlus: svg('<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" x2="19" y1="8" y2="14"/><line x1="22" x2="16" y1="11" y2="11"/>'),
        ban: svg('<circle cx="12" cy="12" r="10"/><path d="m4.9 4.9 14.2 14.2"/>'),
        heart: svg('<path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>'),
        star: svg('<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>'),
        crown: svg('<path d="M11.562 3.266a.5.5 0 0 1 .876 0L15.39 8.87a1 1 0 0 0 1.516.294L21.183 5.5a.5.5 0 0 1 .798.519l-2.834 10.246a1 1 0 0 1-.956.734H5.81a1 1 0 0 1-.957-.734L2.02 6.02a.5.5 0 0 1 .798-.519l4.276 3.664a1 1 0 0 0 1.516-.294z"/><path d="M5 21h14"/>'),
        award: svg('<circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/>'),
        trendingUp: svg('<polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/>'),
        pointer: svg('<path d="M22 14a8 8 0 0 1-8 8"/><path d="M18 11v-1a2 2 0 0 0-2-2a2 2 0 0 0-2 2"/><path d="M14 10V9a2 2 0 0 0-2-2a2 2 0 0 0-2 2v1"/><path d="M10 9.5V4a2 2 0 0 0-2-2a2 2 0 0 0-2 2v10"/><path d="M18 11a2 2 0 1 1 4 0v3a8 8 0 0 1-8 8h-2c-2.8 0-4.5-.86-5.99-2.34l-3.6-3.6a2 2 0 0 1 2.83-2.82L7 15"/>'),
        shuffle: svg('<path d="m18 14 4 4-4 4"/><path d="m18 2 4 4-4 4"/><path d="M2 18h1.973a4 4 0 0 0 3.3-1.7l5.454-7.6a4 4 0 0 1 3.3-1.7H22"/><path d="M2 6h1.972a4 4 0 0 1 3.6 2.2"/><path d="M22 18h-6.041a4 4 0 0 1-3.3-1.8l-.359-.45"/>'),
        link: svg('<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>'),
        calendar: svg('<rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/>'),
        info: svg('<circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>'),
        snowflake: svg('<line x1="2" x2="22" y1="12" y2="12"/><line x1="12" x2="12" y1="2" y2="22"/><path d="m20 16-4-4 4-4"/><path d="m4 8 4 4-4 4"/><path d="m16 4-4 4-4-4"/><path d="m8 20 4-4 4 4"/>'),
        zap: svg('<path d="M4 14a1 1 0 0 1-.78-1.63l9.9-10.2a.5.5 0 0 1 .86.46l-1.92 6.02A1 1 0 0 0 13 10h7a1 1 0 0 1 .78 1.63l-9.9 10.2a.5.5 0 0 1-.86-.46l1.92-6.02A1 1 0 0 0 11 14z"/>'),
        bot: svg('<path d="M12 8V4H8"/><rect width="16" height="12" x="4" y="8" rx="2"/><path d="M2 14h2"/><path d="M20 14h2"/><path d="M15 13v2"/><path d="M9 13v2"/>'),
        alert: svg('<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/>'),
        save: svg('<path d="M15.2 3a2 2 0 0 1 1.4.6l3.8 3.8a2 2 0 0 1 .6 1.4V19a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z"/><path d="M17 21v-7a1 1 0 0 0-1-1H8a1 1 0 0 0-1 1v7"/><path d="M7 3v4a1 1 0 0 0 1 1h7"/>'),
        mousePointer: svg('<path d="M12.586 12.586 19 19"/><path d="M3.688 3.037a.497.497 0 0 0-.651.651l6.5 15.999a.501.501 0 0 0 .947-.062l1.569-6.083a2 2 0 0 1 1.448-1.479l6.124-1.579a.5.5 0 0 0 .063-.947z"/>'),
        dotGreen: '<span class="status-dot green"></span>',
        dotGray: '<span class="status-dot gray"></span>',
    };

    // 12 vector ornaments. Shading gradients live once in the hidden
    // <svg id="orn-defs"> sprite in index.php and are referenced by id.
    const orn = (inner) => `<svg class="orn-svg" viewBox="0 0 40 40" fill="none" aria-hidden="true" focusable="false">${inner}</svg>`;
    const cap = '<rect x="16.5" y="3.5" width="7" height="5" rx="1.6" fill="url(#og-cap)"/><path d="M18.5 3.8a1.6 1.6 0 0 1 3 0" stroke="#fde68a" stroke-width="1.2"/>';
    const shine = (x = 14.5, y = 16) => `<ellipse cx="${x}" cy="${y}" rx="2.6" ry="4.4" transform="rotate(-28 ${x} ${y})" fill="#fff" opacity="0.55"/>`;

    window.ORNAMENT_SVGS = {
        star: orn(`
            <path d="M20 3.5 24.5 13l10.4 1.3-7.6 7.2 2 10.3L20 26.6l-9.3 5.2 2-10.3-7.6-7.2L15.5 13 20 3.5Z" fill="url(#og-gold)" stroke="#fffbeb" stroke-width="1.4" stroke-linejoin="round"/>
            <path d="M20 9.5 22.4 15l5.6.7-4.1 3.8" stroke="#fffbeb" stroke-width="1.3" stroke-linecap="round" opacity="0.7"/>
        `),
        ball_red: orn(`${cap}
            <circle cx="20" cy="22.5" r="13" fill="url(#og-red)"/>
            <path d="M8.2 20.5c4 3 19.6 3 23.6 0" stroke="#fde68a" stroke-width="1.8" stroke-linecap="round" opacity="0.9"/>
            <path d="M9 26c4 2.6 18 2.6 22 0" stroke="#fde68a" stroke-width="1.2" stroke-dasharray="1.5 2.5" stroke-linecap="round"/>
            ${shine()}
        `),
        ball_gold: orn(`${cap}
            <circle cx="20" cy="22.5" r="13" fill="url(#og-gold)"/>
            <path d="M20 12.5v20M10 22.5h20" stroke="#fffbeb" stroke-width="1.1" opacity="0.55"/>
            <circle cx="20" cy="22.5" r="3.2" fill="#fffbeb" opacity="0.65"/>
            ${shine()}
        `),
        ball_blue: orn(`${cap}
            <circle cx="20" cy="22.5" r="13" fill="url(#og-blue)"/>
            <path d="M11 24l4.5-4 4.5 4 4.5-4 4.5 4" stroke="#e0f2fe" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
            ${shine()}
        `),
        bell: orn(`
            <path d="M16 8.5c1.2-2.6 6.8-2.6 8 0" stroke="#ef4444" stroke-width="2.2" stroke-linecap="round"/>
            <path d="M20 8.5c-6 0-9 5-9 12l-3 6.5h24l-3-6.5c0-7-3-12-9-12Z" fill="url(#og-gold)" stroke="#fffbeb" stroke-width="1.2" stroke-linejoin="round"/>
            <rect x="8" y="25.5" width="24" height="3" rx="1.5" fill="#d97706"/>
            <circle cx="20" cy="31" r="3" fill="#b45309"/>
            <path d="M15 15.5c.6-2 2-3.4 4-3.8" stroke="#fff" stroke-width="1.8" stroke-linecap="round" opacity="0.65"/>
        `),
        gift: orn(`
            <rect x="7" y="15" width="26" height="19" rx="3" fill="url(#og-red)"/>
            <rect x="5.5" y="11.5" width="29" height="6.5" rx="2" fill="#dc2626"/>
            <rect x="17.5" y="11.5" width="5" height="22.5" fill="url(#og-gold)"/>
            <path d="M20 11.5c-3-5.5-9-5.5-7.6-1.2.6 1.6 4.6 1.2 7.6 1.2Z" fill="url(#og-gold)"/>
            <path d="M20 11.5c3-5.5 9-5.5 7.6-1.2-.6 1.6-4.6 1.2-7.6 1.2Z" fill="url(#og-gold)"/>
            <rect x="9" y="19" width="5" height="11" rx="2" fill="#fff" opacity="0.18"/>
        `),
        santa: orn(`
            <path d="M8 18.5 20 4.5l11.5 13.5Z" fill="url(#og-red)"/>
            <circle cx="20" cy="23.5" r="9.5" fill="#fdba74"/>
            <path d="M10 24c0 7.2 4.4 11.5 10 11.5S30 31.2 30 24c-3.5 2.6-16.5 2.6-20 0Z" fill="#f8fafc"/>
            <rect x="8" y="16.5" width="24" height="5" rx="2.5" fill="#f8fafc"/>
            <circle cx="20" cy="4.8" r="3" fill="#f8fafc"/>
            <circle cx="16.6" cy="23" r="1.4" fill="#1e293b"/><circle cx="23.4" cy="23" r="1.4" fill="#1e293b"/>
            <circle cx="20" cy="26" r="1.6" fill="#f87171"/>
        `),
        snowman: orn(`
            <circle cx="20" cy="27.5" r="9" fill="url(#og-snow)"/>
            <circle cx="20" cy="15.5" r="6.5" fill="url(#og-snow)"/>
            <rect x="13" y="8.6" width="14" height="2.6" rx="1.2" fill="#1e293b"/>
            <rect x="15.5" y="3" width="9" height="6.2" rx="1.2" fill="#334155"/>
            <rect x="15.5" y="6.6" width="9" height="1.6" fill="#ef4444"/>
            <path d="M13.5 21h13" stroke="#ef4444" stroke-width="3" stroke-linecap="round"/>
            <path d="M24 21.5v5" stroke="#ef4444" stroke-width="3" stroke-linecap="round"/>
            <circle cx="17.8" cy="14.4" r="1.1" fill="#0f172a"/><circle cx="22.2" cy="14.4" r="1.1" fill="#0f172a"/>
            <path d="M20 16.2l4.6 1-4.6 1.1Z" fill="#f97316"/>
            <circle cx="20" cy="26" r="1" fill="#334155"/><circle cx="20" cy="30" r="1" fill="#334155"/>
        `),
        candy: orn(`
            <path d="M16 34V16c0-5 3.6-8 7.6-8 3.6 0 6 2.5 6 5.6" stroke="#f8fafc" stroke-width="6.5" stroke-linecap="round"/>
            <path d="M16 34V16c0-5 3.6-8 7.6-8 3.6 0 6 2.5 6 5.6" stroke="#ef4444" stroke-width="6.5" stroke-linecap="round" stroke-dasharray="3.6 4.4"/>
            <path d="M14.4 30V16.5c0-3 1.6-5.4 4-6.6" stroke="#fff" stroke-width="1.3" stroke-linecap="round" opacity="0.6"/>
        `),
        mandarin: orn(`
            <circle cx="20" cy="23" r="12" fill="url(#og-orange)"/>
            <path d="M20 11.2c0-3.6 3-5.6 6.2-4.6-1 3.2-3.6 4.6-6.2 4.6Z" fill="#22c55e"/>
            <path d="M20 11.2c-.6-2-2.2-3.2-4.4-3" stroke="#15803d" stroke-width="1.4" stroke-linecap="round"/>
            <g fill="#9a3412" opacity="0.25"><circle cx="24" cy="20" r=".8"/><circle cx="26" cy="26" r=".8"/><circle cx="17" cy="29" r=".8"/><circle cx="21" cy="25" r=".8"/></g>
            ${shine(15, 18)}
        `),
        snowflake: orn(`
            <circle cx="20" cy="20" r="16" fill="url(#og-ice)" opacity="0.45"/>
            <g stroke="#e0f2fe" stroke-width="2.3" stroke-linecap="round">
                <line x1="20" y1="5" x2="20" y2="35"/><line x1="7" y1="12.5" x2="33" y2="27.5"/><line x1="33" y1="12.5" x2="7" y2="27.5"/>
                <path d="M16.5 7.5 20 10.5l3.5-3M16.5 32.5 20 29.5l3.5 3M8 17l4.4.6L13.5 13M32 23l-4.4-.6-1.1 4.6M8 23l4.4-.6 1.1 4.6M32 17l-4.4.6L26.5 13" stroke-width="1.6"/>
            </g>
            <circle cx="20" cy="20" r="3.6" fill="#38bdf8" stroke="#e0f2fe" stroke-width="1.2"/>
        `),
        angel: orn(`
            <path d="M20 20 8.5 12.5c-2.2 4-2.2 10.5 0 15L20 20Z" fill="url(#og-red)"/>
            <path d="M20 20l11.5-7.5c2.2 4 2.2 10.5 0 15L20 20Z" fill="url(#og-red)"/>
            <path d="M18 22l-5 12.5M22 22l5 12.5" stroke="#b91c1c" stroke-width="3.6" stroke-linecap="round"/>
            <circle cx="20" cy="20" r="4.2" fill="url(#og-gold)" stroke="#fffbeb" stroke-width="1"/>
            <path d="M10.5 16.5c1.6-.8 3.6-.6 5 .6" stroke="#fff" stroke-width="1.3" stroke-linecap="round" opacity="0.5"/>
        `),
    };

    window.renderOrnamentIcon = (type) => window.ORNAMENT_SVGS[type] || window.ORNAMENT_SVGS.star;
})();
