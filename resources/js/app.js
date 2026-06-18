import axios from 'axios';
import '../css/app.css';

axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

if (csrfToken) {
    axios.defaults.headers.common['X-CSRF-TOKEN'] = csrfToken;
}

const app = document.querySelector('#app');

app.innerHTML = `
<main class="shell">
    <section class="hero-card">
        <div>
            <p class="eyebrow">AI Notes Management System</p>
            <h1>Write notes, summarize them, and search by meaning.</h1>
            <p class="lede">A small Laravel app with CRUD APIs, semantic search, AI summaries, pagination, and a lightweight frontend.</p>
        </div>
        <div class="hero-stats">
            <div><strong>CRUD</strong><span>Create, update, delete, read</span></div>
            <div><strong>AI Search</strong><span>Embedding-style ranking</span></div>
            <div><strong>Summary</strong><span>One-click note summary</span></div>
        </div>
    </section>

    <section class="grid">
        <form id="note-form" class="panel form-panel">
            <h2>Create note</h2>
            <label>Title<input name="title" maxlength="255" placeholder="Sprint planning" required></label>
            <label>Content<textarea name="content" rows="8" placeholder="Capture the note content..." required></textarea></label>
            <button type="submit">Save note</button>
            <p class="hint">POST /api/notes</p>
        </form>

        <section class="panel">
            <div class="panel-head">
                <h2>Search</h2>
                <span>GET /api/notes/search</span>
            </div>
            <div class="search-row">
                <input id="search-input" placeholder="Search by meaning, not just keywords" />
                <button id="search-button" type="button">Search</button>
            </div>
            <pre id="search-result" class="json-block">Query the notes using semantic search.</pre>
        </section>
    </section>

    <section class="panel list-panel">
        <div class="panel-head">
            <h2>Notes</h2>
            <span id="pagination-meta">Loading...</span>
        </div>
        <div id="notes-list" class="notes-list"></div>
        <div class="pager">
            <button id="prev-page" type="button">Previous</button>
            <button id="next-page" type="button">Next</button>
        </div>
    </section>
</main>
`;

const state = {
    page: 1,
    limit: 6,
    lastPage: 1,
};

const notesList = document.querySelector('#notes-list');
const paginationMeta = document.querySelector('#pagination-meta');
const prevPageButton = document.querySelector('#prev-page');
const nextPageButton = document.querySelector('#next-page');
const searchInput = document.querySelector('#search-input');
const searchButton = document.querySelector('#search-button');
const searchResult = document.querySelector('#search-result');
const noteForm = document.querySelector('#note-form');

function escapeHtml(value) {
    return String(value)
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#39;');
}

function renderNotes(notes) {
    if (!notes.length) {
        notesList.innerHTML = '<article class="empty-state">No notes yet. Add one to get started.</article>';
        return;
    }

    notesList.innerHTML = notes.map((note) => `
        <article class="note-card" data-id="${note.id}">
            <div class="note-top">
                <div>
                    <h3>${escapeHtml(note.title)}</h3>
                    <p>${escapeHtml(note.content)}</p>
                </div>
                <button class="summary-button" data-summary-id="${note.id}">Summary</button>
            </div>
            <div class="note-meta">
                <span>${note.summary ? escapeHtml(note.summary) : 'No summary yet'}</span>
                <div class="note-actions">
                    <button data-delete-id="${note.id}">Delete</button>
                </div>
            </div>
        </article>
    `).join('');
}

async function loadNotes() {
    const response = await axios.get('/api/notes', {
        params: {
            page: state.page,
            limit: state.limit,
        },
    });

    const { data, meta } = response.data;
    state.lastPage = meta.last_page;
    renderNotes(data);
    paginationMeta.textContent = `Page ${meta.current_page} of ${meta.last_page} · ${meta.total} notes`;
    prevPageButton.disabled = state.page <= 1;
    nextPageButton.disabled = state.page >= state.lastPage;
}

async function searchNotes() {
    const query = searchInput.value.trim();

    if (!query) {
        searchResult.textContent = 'Enter a search query first.';
        return;
    }

    const response = await axios.get('/api/notes/search', {
        params: {
            query,
            limit: 5,
        },
    });

    searchResult.textContent = JSON.stringify(response.data, null, 2);
}

noteForm.addEventListener('submit', async (event) => {
    event.preventDefault();

    const formData = new FormData(noteForm);

    await axios.post('/api/notes', {
        title: formData.get('title'),
        content: formData.get('content'),
    });

    noteForm.reset();
    await loadNotes();
});

searchButton.addEventListener('click', searchNotes);

prevPageButton.addEventListener('click', async () => {
    if (state.page > 1) {
        state.page -= 1;
        await loadNotes();
    }
});

nextPageButton.addEventListener('click', async () => {
    if (state.page < state.lastPage) {
        state.page += 1;
        await loadNotes();
    }
});

notesList.addEventListener('click', async (event) => {
    const summaryId = event.target.closest('[data-summary-id]')?.dataset.summaryId;
    const deleteId = event.target.closest('[data-delete-id]')?.dataset.deleteId;

    if (summaryId) {
        const response = await axios.post(`/api/notes/${summaryId}/summary`);
        searchResult.textContent = JSON.stringify(response.data, null, 2);
        await loadNotes();
    }

    if (deleteId) {
        await axios.delete(`/api/notes/${deleteId}`);
        await loadNotes();
    }
});

loadNotes().catch((error) => {
    paginationMeta.textContent = 'Failed to load notes';
    notesList.innerHTML = `<article class="empty-state">${escapeHtml(error.message)}</article>`;
});
