// Mouvement du site. Voir aussi public/assets/css/mouvement.css.
(function () {
    const racine = document.documentElement;
    if (!racine.classList.contains('mv')) return; // le visiteur demande moins d'animations

    // ---------- Apparitions au défilement ----------
    const blocs = document.querySelectorAll('[data-mv]');
    if ('IntersectionObserver' in window) {
        // La grande marge du haut montre aussi ce qu'un défilement rapide a sauté.
        const observateur = new IntersectionObserver((entrees) => {
            entrees.filter((e) => e.isIntersecting).forEach(({ target }, i) => {
                observateur.unobserve(target);
                target.style.setProperty('--rang', Math.min(i, 5));
                target.classList.add('la');
            });
        }, { rootMargin: '100000px 0px -6% 0px', threshold: 0.05 });
        blocs.forEach((bloc) => observateur.observe(bloc));
    } else {
        blocs.forEach((bloc) => bloc.classList.add('la'));
    }

    // ---------- Accueil : la plume souligne les mots, puis clique ----------
    const mots = document.querySelector('.souligne');
    if (mots) (document.fonts?.ready ?? Promise.resolve()).then(() => souligner(mots));

    function souligner(mots) {
        const dessin = mots.querySelector('.souligne-trait');
        const trace = dessin.querySelector('path');
        const plume = mots.querySelector('.souligne-plume');
        const cadre = mots.getBoundingClientRect();
        const boite = dessin.getBoundingClientRect();
        const vue = dessin.viewBox.baseVal;
        const longueur = trace.getTotalLength();

        // Le chemin du dessin est étiré à la largeur des mots : on convertit chaque point en pixels.
        const points = Array.from({ length: 31 }, (_, i) => {
            const p = trace.getPointAtLength(longueur * i / 30);
            return {
                x: boite.left - cadre.left + p.x / vue.width * boite.width,
                y: boite.top - cadre.top + p.y / vue.height * boite.height,
            };
        });
        const debut = points[0], fin = points[points.length - 1];
        const reglage = { duration: 1050, delay: 450, easing: 'cubic-bezier(.6, .05, .2, 1)', fill: 'both' };

        plume.animate([{ opacity: 0 }, { opacity: 1 }], { duration: 220, delay: 230, fill: 'both' });
        // L'encre apparaît exactement là où passe la pointe.
        dessin.animate(points.map((p) => ({
            clipPath: 'inset(-100% ' + (boite.right - cadre.left - p.x) + 'px -100% -4%)',
        })), reglage);
        const geste = plume.animate(points.map((p, i) => ({
            transform: 'translate(' + p.x + 'px, ' + p.y + 'px) rotate(' + Math.sin(i / 30 * Math.PI * 3) * 5 + 'deg)',
        })), reglage);

        geste.finished.then(() => {
            dessin.classList.add('trace');
            dessin.getAnimations().forEach((a) => a.cancel());
            const ici = 'translate(' + fin.x + 'px, ' + fin.y + 'px)';
            plume.animate([
                { transform: ici + ' scale(1)' },
                { transform: ici + ' scale(.78)', offset: 0.4 },
                { transform: ici + ' scale(1)' },
            ], { duration: 260, easing: 'ease-in-out' });
            setTimeout(() => onde(mots.closest('.hero-encre'), fin, mots), 110);
            plume.animate([{ opacity: 1 }, { opacity: 0 }], { duration: 350, delay: 700, fill: 'forwards' });
        }).catch(() => {});
    }

    function onde(fond, point, mots) {
        if (!fond) return;
        const a = fond.getBoundingClientRect(), b = mots.getBoundingClientRect();
        [0, 160].forEach((delai) => {
            const cercle = document.createElement('span');
            cercle.className = 'hero-onde';
            cercle.style.left = b.left - a.left + point.x + 'px';
            cercle.style.top = b.top - a.top + point.y + 'px';
            fond.appendChild(cercle);
            cercle.style.width = cercle.style.height = Math.max(a.width, a.height) * 1.6 + 'px';
            cercle.animate([
                { transform: 'translate(-50%, -50%) scale(.01)', opacity: 1 },
                { transform: 'translate(-50%, -50%) scale(1)', opacity: 0 },
            ], { duration: 1400, delay: delai, easing: 'cubic-bezier(.15, .6, .3, 1)' }).finished.finally(() => cercle.remove());
        });
    }

    // ---------- Une goutte d'encre dans le bouton touché ----------
    document.addEventListener('pointerdown', (e) => {
        const bouton = e.target.closest?.('a, button');
        if (!bouton || bouton.disabled) return;
        const style = getComputedStyle(bouton);
        const cadre = bouton.getBoundingClientRect();
        // Seulement les vrais boutons, ceux qui ont un fond.
        if (/^(transparent|rgba\(0, 0, 0, 0\))$/.test(style.backgroundColor) || cadre.height > 70 || style.display === 'inline') return;

        if (style.position === 'static') bouton.style.position = 'relative';
        bouton.style.overflow = 'hidden';
        const x = e.clientX - cadre.left, y = e.clientY - cadre.top;
        const rayon = Math.hypot(Math.max(x, cadre.width - x), Math.max(y, cadre.height - y)) * 1.15;
        const goutte = document.createElement('span');
        goutte.className = 'goutte';
        Object.assign(goutte.style, { width: rayon * 2 + 'px', height: rayon * 2 + 'px', left: x - rayon + 'px', top: y - rayon + 'px' });
        bouton.appendChild(goutte);
        goutte.addEventListener('animationend', () => goutte.remove());
    });

    // ---------- J'aime : le cœur bat et lâche quelques gouttes ----------
    window.battreCoeur = (bouton) => {
        const coeur = bouton.querySelector('i');
        coeur.animate([{ scale: 1 }, { scale: 1.45 }, { scale: 0.9 }, { scale: 1 }], { duration: 420, easing: 'ease-out' });
        const c = coeur.getBoundingClientRect();
        for (let i = 0; i < 7; i++) {
            const angle = -Math.PI / 2 + (i - 3) * 0.55, distance = 20 + (i % 3) * 7, taille = 4 + (i % 3) * 2;
            const g = document.createElement('span');
            g.style.cssText = 'position:fixed;z-index:60;pointer-events:none;border-radius:50%;background:#ef4444;width:' + taille + 'px;height:' + taille
                + 'px;left:' + (c.left + c.width / 2 - taille / 2) + 'px;top:' + (c.top + c.height / 2 - taille / 2) + 'px';
            document.body.appendChild(g);
            const x = Math.cos(angle) * distance, y = Math.sin(angle) * distance;
            g.animate([
                { transform: 'translate(0, 0) scale(.4)', opacity: 1 },
                { transform: 'translate(' + x + 'px, ' + y + 'px) scale(1)', opacity: 1, offset: 0.55 },
                { transform: 'translate(' + x * 1.15 + 'px, ' + (y + 16) + 'px) scale(.5)', opacity: 0 },
            ], { duration: 620, easing: 'ease-out' }).finished.finally(() => g.remove());
        }
    };

    // ---------- Lecture d'un article : le trait d'encre avance avec le texte ----------
    const texte = document.querySelector('[data-lecture]');
    const modele = document.querySelector('.barre-haute svg, #sidebar svg');
    if (texte && modele) suivreLecture(texte, modele);

    function suivreLecture(texte, modele) {
        const haut = document.querySelector('.barre-haute');
        const zone = haut ? null : texte.closest('main'); // dans l'espace auteur, c'est <main> qui défile
        const ligne = document.createElement('div');
        ligne.className = 'lecture';
        ligne.setAttribute('aria-hidden', 'true');
        ligne.innerHTML = '<div class="lecture-trait"></div>';
        const plume = modele.cloneNode(true);
        plume.setAttribute('class', 'lecture-plume');
        ligne.appendChild(plume);
        document.body.appendChild(ligne);
        const trait = ligne.firstChild;

        let attente = false;
        const placer = () => {
            attente = false;
            const bord = zone ? zone.getBoundingClientRect() : { top: haut.getBoundingClientRect().bottom, left: 0, width: racine.clientWidth };
            const t = texte.getBoundingClientRect();
            const visible = window.innerHeight - bord.top;
            // 0 quand le texte commence, 1 quand sa dernière ligne est à l'écran
            const chemin = Math.max(t.height - visible * 0.6, 1);
            const avance = Math.min(Math.max((bord.top + visible * 0.4 - t.top) / chemin, 0), 1);
            Object.assign(ligne.style, { top: bord.top + 'px', left: bord.left + 'px', width: bord.width + 'px' });
            trait.style.transform = 'scaleX(' + avance + ')';
            plume.style.transform = 'translateX(' + Math.min(avance * bord.width, bord.width - 24) + 'px)';
            plume.style.opacity = avance > 0 && avance < 1 ? 1 : 0;
        };
        const demander = () => { if (!attente) { attente = true; requestAnimationFrame(placer); } };
        (zone || window).addEventListener('scroll', demander, { passive: true });
        window.addEventListener('resize', demander);
        placer();
    }

    // ---------- Chiffres ----------
    const compter = (el) => {
        const total = parseInt(el.textContent, 10);
        if (!total) return;
        const debut = performance.now(), duree = Math.min(300 + total * 60, 900);
        const pas = (t) => {
            const p = Math.min(Math.max((t - debut) / duree, 0), 1);
            el.textContent = Math.round(total * (1 - Math.pow(1 - p, 3)));
            if (p < 1) requestAnimationFrame(pas);
        };
        requestAnimationFrame(pas);
    };
    const chiffres = document.querySelectorAll('[data-compteur]');
    if (chiffres.length && 'IntersectionObserver' in window) {
        const guetteur = new IntersectionObserver((entrees) => entrees.filter((e) => e.isIntersecting).forEach((e) => {
            guetteur.unobserve(e.target);
            compter(e.target);
        }));
        chiffres.forEach((el) => guetteur.observe(el));
    }

    // ---------- De la liste à l'article : la photo s'agrandit ----------
    document.addEventListener('click', (e) => {
        const carte = e.target.closest('a')?.closest('.carte-article');
        const photo = carte?.querySelector('.pinceau');
        if (!photo) return;
        // Un nom de transition ne peut servir qu'une fois par page.
        document.querySelectorAll('.carte-article .pinceau').forEach((el) => { el.style.viewTransitionName = ''; });
        photo.style.viewTransitionName = 'couverture';
    });
})();
