/**
 * Géocodage automatique des centres avec OpenStreetMap / Nominatim.
 * La requête utilise l'adresse physique, la ville et la Tunisie.
 * Les coordonnées sont proposées automatiquement dans les champs du centre.
 */
export function initGeocodageCentres() {
    const configurations = [
        {
            adresse: document.getElementById('address_name'),
            ville: document.getElementById('ville_id'),
            code: document.getElementById('code'),
            latitude: document.getElementById('latitude'),
            longitude: document.getElementById('longitude')
        },
        {
            adresse: document.getElementById('f_adresse_name'),
            ville: document.getElementById('f_ville_id'),
            code: document.getElementById('f_code'),
            latitude: document.getElementById('f_latitude'),
            longitude: document.getElementById('f_longitude')
        }
    ];

    configurations.forEach((cfg) => {
        if (!cfg.adresse || !cfg.ville || !cfg.latitude || !cfg.longitude) return;

        let timer = null;
        let derniereRecherche = '';

        const chercher = async () => {
            const adresse = (cfg.adresse.value || '').trim();
            const ville = cfg.ville.options[cfg.ville.selectedIndex]?.text || '';
            const code = cfg.code?.value?.trim() || '';

            if (adresse.length < 3 || !ville || !cfg.ville.value) return;

            const recherche = [adresse, code, ville, 'Tunisie'].filter(Boolean).join(', ');
            if (recherche === derniereRecherche) return;
            derniereRecherche = recherche;

            const params = new URLSearchParams({
                format: 'jsonv2',
                q: recherche,
                countrycodes: 'tn',
                limit: '1',
                addressdetails: '1'
            });

            try {
                const response = await fetch(
                    'https://nominatim.openstreetmap.org/search?' + params.toString(),
                    { headers: { 'Accept': 'application/json', 'Accept-Language': 'fr' } }
                );
                if (!response.ok) throw new Error('Service de localisation indisponible');
                const resultats = await response.json();

                if (resultats.length) {
                    const position = resultats[0];
                    cfg.latitude.value = Number(position.lat).toFixed(6);
                    cfg.longitude.value = Number(position.lon).toFixed(6);
                    cfg.latitude.dispatchEvent(new Event('change', { bubbles: true }));
                    cfg.longitude.dispatchEvent(new Event('change', { bubbles: true }));
                    afficherEtat(cfg, 'Coordonnées trouvées automatiquement.', true);
                } else {
                    afficherEtat(cfg, 'Adresse non trouvée automatiquement. Vérifiez la rue et la ville ; vous pouvez saisir les coordonnées manuellement.', false);
                }
            } catch (error) {
                derniereRecherche = '';
                afficherEtat(cfg, 'Géolocalisation momentanément indisponible. Vérifiez votre connexion Internet ou saisissez les coordonnées manuellement.', false);
            }
        };

        const programmer = () => {
            clearTimeout(timer);
            derniereRecherche = '';
            timer = setTimeout(chercher, 900);
        };

        cfg.adresse.addEventListener('change', programmer);
        cfg.adresse.addEventListener('blur', programmer);
        cfg.ville.addEventListener('change', programmer);
        cfg.code?.addEventListener('change', programmer);

        // À l'ouverture d'un formulaire d'édition, on conserve les coordonnées déjà enregistrées.
        // Une nouvelle recherche est lancée uniquement si l'utilisateur change l'adresse/la ville.
        const aide = document.createElement('small');
        aide.className = 'geocodage-status';
        aide.setAttribute('aria-live', 'polite');
        cfg.longitude.insertAdjacentElement('afterend', aide);
    });
}

function afficherEtat(cfg, message, succes) {
    let aide = cfg.longitude.parentElement?.querySelector('.geocodage-status');
    if (!aide) aide = cfg.longitude.parentElement?.parentElement?.querySelector('.geocodage-status');
    if (aide) {
        aide.textContent = message;
        aide.dataset.success = succes ? '1' : '0';
    }
}
