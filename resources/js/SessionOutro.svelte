<script>
    import { formatDuration, intervalToDuration } from "date-fns";

    let { answerChoices = $bindable(), sessionStartTime = $bindable(), progressPercentage = $bindable(), sessionId } = $props();

    let timeDiff = $state();

    $effect(() => {
        if (answerChoices.length < 2) {
            // cannot compute a diff w/o at least two answers
            return;
        }

        const dateSessionStart = new Date(sessionStartTime);
        const answerChoicesSorted = answerChoices.sort((a, b) => {
            return new Date(a.created_at) - new Date(b.created_at);
        });
        const dateLastAnswer = new Date(answerChoicesSorted.at(-1).created_at);

        const duration = intervalToDuration({ start: dateSessionStart, end: dateLastAnswer });
        timeDiff = formatDuration(duration);
    });

    function createSession(sessionId) {
        axios
            .post('/api/sessions/' + sessionId + '/newfromincorrect')
            .then(function (response) {
                window.location.href = "/sessions/" + response.data.id;
            })
            .catch(function (error) {
                alert(error);
            });
    }
</script>

<div class="card mt-2 mb-4 bg-body-tertiary">
    <div class="card-header bg-transparent d-flex align-items-center gap-2">
        <i class="bi bi-check-lg"></i>
        <span class="fw-semibold">Session complete</span>
        {#if timeDiff}
            <span class="ms-auto small"><i class="bi bi-stopwatch"></i> {timeDiff}</span>
        {/if}
    </div>
    <div class="card-body">
        <div class="row g-2 font-monospace">
            {#if progressPercentage.correct > 0}
                <div class="col-md">
                    <div class="alert alert-success mb-0 py-2 text-center" title="Correct">✓ {progressPercentage.numCorrectAnswers}/{progressPercentage.numAnswers} · {progressPercentage.correct}%</div>
                </div>
            {/if}
            {#if progressPercentage.correctWithHelp > 0}
                <div class="col-md">
                    <div class="alert alert-warning mb-0 py-2 text-center" title="Correct with help">✓ {progressPercentage.numCorrectAnswersWithHelp}/{progressPercentage.numAnswers} · {progressPercentage.correctWithHelp}%</div>
                </div>
            {/if}
            {#if progressPercentage.incorrect > 0}
                <div class="col-md">
                    <div class="alert alert-danger mb-0 py-2 text-center" title="Incorrect">✗ {progressPercentage.numIncorrectAnswers}/{progressPercentage.numAnswers} · {progressPercentage.incorrect}%</div>
                </div>
            {/if}
        </div>
    </div>
    <div class="card-footer py-3 bg-transparent">
        <div class="row g-2">
            <div class="col-md">
                <a href="/sessions/create" class="btn btn-primary w-100">
                    <i class="bi bi-rocket-takeoff"></i> New session</a>
            </div>
            {#if progressPercentage.incorrect > 0}
                <div class="col-md">
                    <button onclick={(() => createSession(sessionId))}
                        class="btn btn-secondary w-100" type="button">
                            <i class="bi bi-repeat"></i> Repeat <span class="badge text-bg-light font-monospace">{progressPercentage.numIncorrectAnswers}</span> incorrect
                    </button>
                </div>
            {/if}
            <div class="col-md">
                <a href="/" class="btn btn-outline-secondary w-100"><i class="bi bi-house-door me-1"></i>Home</a>
            </div>
        </div>
    </div>
</div>
