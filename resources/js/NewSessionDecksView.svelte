<script>
    import { run, preventDefault } from 'svelte/legacy';
    import { format, parseISO } from "date-fns";

    import NewSessionDeckStats from "./NewSessionDeckStats.svelte";
    import NewSessionDeckView from "./NewSessionDeckView.svelte";

    import { UserSettings } from "./UserSettingsStore.js";

    let { moduleId = $bindable(), deckKind = $bindable(), selectDeck, selectedDecks = $bindable() } = $props();

    let decks = $state(undefined);
    let pageNum = $state(getURLParam("page") ?? 1);
    let pageData = $state();

    run(() => {
        moduleId, (() => {
            pageNum = getURLParam("page") ?? 1;
            fetchDecks();
        })();
    });

    // Last day of the university year as MM-DD, e.g. "09-30" (optional)
    const universityYearEnd = document.getElementById("appconfig")?.dataset.universityYearEnd;

    // The date shown on the deck: exam date, else creation date
    function deckDate(deck) {
        return deck.exam_at ?? deck.created_at;
    }

    // The university year of the deck's date, e.g. "2025/26", or "2025" if
    // the year ends on 12-31
    function universityYear(deck) {
        const date = parseISO(deckDate(deck));
        const year = Number(format(date, "yyyy"));
        const endYear = format(date, "MM-dd") > universityYearEnd ? year + 1 : year;
        return universityYearEnd === "12-31" ? `${endYear}` : `${endYear - 1}/${String(endYear).slice(2)}`;
    }

    function getURLParam(p) {
        return new URLSearchParams(window.location.search).get(p);
    }

    function fetchDecks() {
        if (!moduleId) {
            // No module selected yet
            decks = [];
            return;
        }

        decks = undefined; // Show loading spinner

        const url = new URL(window.location);
        url.searchParams.set('module', moduleId);
        url.searchParams.set('kind', deckKind);
        url.searchParams.set('page', pageNum);
        window.history.replaceState({}, '', url);

        axios
            .get("/api/decks?module=" + moduleId +
                "&kind=" + deckKind +
                "&page=" + pageNum
            )
            .then(function (response) {
                pageData = response.data;
                decks = pageData.data;
                decks.sort((a, b) => deckDate(b).localeCompare(deckDate(a)) || b.id - a.id);
            })
            .catch(function (error) {
                alert(error);
            });
    };

    function loadPage(num) {
        pageNum = num;
        fetchDecks();
    }

    function selectDeckKind() {
        if ($UserSettings.last_new_session_deck_kind === deckKind) return; // nothing to do
        var data = {
            last_new_session_deck_kind: deckKind,
        };
        axios
            .put("/api/users/me/settings", data)
            .then(function () {
                $UserSettings.last_new_session_deck_kind = deckKind;
            })
            .catch(function (error) {
                alert(error);
            });

        fetchDecks();
    }
</script>

<div class="row mb-1 py-2 bg-body sticky-top">
    <div class="col">
        <div class="input-group">
            <span class="input-group-text" class:bg-warning-subtle={deckKind !== 'public-rw-listed'}><i class="bi bi-archive"></i></span>
            <select id="kind" class="form-select" bind:value={deckKind} onchange={selectDeckKind}>
                <option value="public-rw-listed" selected={deckKind === 'public-rw-listed'}>Main decks</option>
                <option value="user" selected={deckKind === 'user'}>Your decks</option>
                <option value="public" selected={deckKind === 'public'}>User decks</option>
                <option value="bookmarked" selected={deckKind === 'bookmarked'}>Bookmarked decks</option>
            </select>
        </div>
    </div>
</div>

<NewSessionDeckStats bind:decks bind:moduleId />

<div class="row">
    {#if decks}
        {#each decks as deck, i (deck.id)}
            {#if universityYearEnd && (i === 0 || universityYear(deck) !== universityYear(decks[i - 1]))}
                <div class="col-12 d-flex align-items-center gap-3 mt-2 mb-3 fw-semibold text-body-emphasis">
                    {universityYear(deck)}
                    <hr class="flex-grow-1 my-0 text-body-secondary">
                </div>
            {/if}
            <NewSessionDeckView bind:deck={decks[i]} {selectDeck} bind:selectedDecks />
        {:else}
            <div class="col">
                <div class="alert alert-light">
                    No decks found! Create a new deck <a href="/decks" class="alert-link">here</a>.
                </div>
            </div>
        {/each}
    {:else}
        <div class="d-flex justify-content-center">
            <div class="spinner-border text-secondary" role="status">
                <span class="visually-hidden">Loading decks ...</span>
            </div>
        </div>
    {/if}
</div>

{#if pageData && pageData.total > 0}
    <div class="row sticky-bottom bg-body mt-3 pt-3">
        <div class="col">
            <p class="small text-muted">
                Showing <span class="fw-semibold">{pageData.from}</span>
                to <span class="fw-semibold">{pageData.to}</span>
                of <span class="fw-semibold">{pageData.total}</span> decks
            </p>
        </div>
        {#if pageData.last_page > 1}
            <div class="col">
                <nav>
                    <ul class="pagination">
                        <li class="page-item" class:disabled={pageData.prev_page_url === null}>
                            <button class="page-link" onclick={preventDefault(()=> {
                                pageData.prev_page_url && loadPage(pageData.current_page - 1);
                            })}>‹</button>
                        </li>
                        {#each pageData.links.slice(1, pageData.links.length - 1) as link}
                            <li class="page-item d-none d-sm-block" class:disabled={link.active || !link.url}>
                                <button class="page-link" onclick={preventDefault(()=> {
                                    link.url && loadPage(link.label);
                                })}>{link.label}</button>
                            </li>
                        {/each}
                        <li class="page-item" class:disabled={pageData.next_page_url === null}>
                            <button class="page-link" onclick={preventDefault(()=> {
                                pageData.next_page_url && loadPage(pageData.current_page + 1);
                            })}>›</button>
                        </li>
                    </ul>
                </nav>
            </div>
        {/if}
    </div>
{/if}
