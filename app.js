const API_URL = 'api.php';

function showMessage(text, isError = false) {
    const box = document.getElementById('feedback');
    box.textContent = text;
    box.className = 'feedback ' + (isError ? 'error' : 'success');
    setTimeout(() => box.classList.add('hidden'), 4000);
}

async function loadEntreprises() {
    try {
        const res = await fetch(`${API_URL}?action=entreprises`);
        const entreprises = await res.json();
        const select = document.getElementById('offre-entreprise');
        select.innerHTML = '<option value="">-- Choisir une entreprise --</option>';
        entreprises.forEach(ent => {
            const opt = document.createElement('option');
            opt.value = ent.id;
            opt.textContent = `${ent.nom} (${ent.ville || 'Ville non précisée'})`;
            select.appendChild(opt);
        });
    } catch (err) {
        showMessage('Impossible de charger les entreprises.', true);
    }
}

async function loadOffres() {
    const list = document.getElementById('offres-list');
    try {
        const res = await fetch(`${API_URL}?action=offres`);
        const offres = await res.json();

        if (offres.length === 0) {
            list.innerHTML = '<p>Aucune offre disponible. Ajoutez la première offre ci-dessus !</p>';
            return;
        }

        list.innerHTML = '';
        offres.forEach(offre => {
            const card = document.createElement('div');
            card.className = `offer-card ${offre.statut === 'clôturée' ? 'cloturee' : ''}`;
            const nextStatut = offre.statut === 'ouverte' ? 'clôturée' : 'ouverte';

            card.innerHTML = `
                <span class="badge ${offre.statut}">${offre.statut}</span>
                <h3>${escapeHTML(offre.titre)}</h3>
                <p><strong>Entreprise :</strong> ${escapeHTML(offre.entreprise_nom)} (${escapeHTML(offre.entreprise_ville || '')})</p>
                <p><strong>Type :</strong> ${escapeHTML(offre.type)}</p>
                <p>${escapeHTML(offre.description || 'Aucune description.')}</p>
                <div>
                    <button class="btn-warning" onclick="toggleStatut(${offre.id}, '${nextStatut}')">
                        Passer en "${nextStatut}"
                    </button>
                    <button class="btn-danger" onclick="deleteOffre(${offre.id}, '${escapeHTML(offre.titre)}')">
                        Supprimer
                    </button>
                </div>
            `;
            list.appendChild(card);
        });
    } catch (err) {
        list.innerHTML = '<p>Erreur lors du chargement des offres.</p>';
    }
}

function escapeHTML(str) {
    return String(str).replace(/[&<>"']/g, m => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[m]));
}

document.getElementById('form-entreprise').addEventListener('submit', async (e) => {
    e.preventDefault();
    const data = {
        nom: document.getElementById('ent-nom').value,
        secteur: document.getElementById('ent-secteur').value,
        ville: document.getElementById('ent-ville').value,
        site_web: document.getElementById('ent-site').value
    };

    const res = await fetch(`${API_URL}?action=entreprises`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    });
    const result = await res.json();

    if (!res.ok) {
        showMessage(result.error || 'Erreur lors de la création', true);
    } else {
        showMessage('Entreprise enregistrée avec succès !');
        e.target.reset();
        loadEntreprises();
    }
});

document.getElementById('form-offre').addEventListener('submit', async (e) => {
    e.preventDefault();
    const data = {
        entreprise_id: document.getElementById('offre-entreprise').value,
        titre: document.getElementById('offre-titre').value,
        type: document.getElementById('offre-type').value,
        statut: document.getElementById('offre-statut').value,
        description: document.getElementById('offre-desc').value
    };

    const res = await fetch(`${API_URL}?action=offres`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    });
    const result = await res.json();

    if (!res.ok) {
        showMessage(result.error || 'Erreur lors de la création', true);
    } else {
        showMessage('Offre publiée avec succès !');
        e.target.reset();
        loadOffres();
    }
});

async function toggleStatut(id, nouveauStatut) {
    const res = await fetch(`${API_URL}?action=toggle_statut&id=${id}`, {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ statut: nouveauStatut })
    });
    if (res.ok) {
        showMessage(`Statut passé à "${nouveauStatut}".`);
        loadOffres();
    }
}

async function deleteOffre(id, titre) {
    if (!confirm(`Supprimer l'offre "${titre}" ? Cette action est irréversible.`)) return;
    const res = await fetch(`${API_URL}?action=delete_offre&id=${id}`, { method: 'DELETE' });
    if (res.ok) {
        showMessage('Offre supprimée.');
        loadOffres();
    }
}

loadEntreprises();
loadOffres();