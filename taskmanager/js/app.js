// Small jQuery extras. Nothing here is required, the app also works with JS off
// (filters, sorting, saving and validation are all done by PHP).

document.documentElement.classList.add("js");

$(function () {
    // selects with data-autosubmit submit their form on change (no "apply" button needed)
    $(document).on("change", "select[data-autosubmit]", function () {
        $(this).closest("form").trigger("submit");
    });

    // confirm before delete
    $(document).on("submit", "form[data-confirm]", function (event) {
        if (!window.confirm($(this).data("confirm"))) {
            event.preventDefault();
        }
    });

    // burger menu on mobile
    $(".menu-toggle").on("click", function () {
        var open = $("#sidebar").toggleClass("is-open").hasClass("is-open");
        $(this).attr("aria-expanded", open ? "true" : "false");
    });

    // flash messages: close button, and the green ones disappear by themselves
    $(document).on("click", ".flash-close", function () {
        $(this).closest(".flash").fadeOut(150, function () { $(this).remove(); });
    });
    setTimeout(function () {
        $(".flash-success").fadeOut(300, function () { $(this).remove(); });
    }, 4500);

    // pressing "/" focuses the search box (like on GitHub)
    $(document).on("keydown", function (event) {
        var tag = (event.target.tagName || "").toLowerCase();
        if (event.key === "/" && tag !== "input" && tag !== "textarea" && tag !== "select") {
            var $search = $("input[data-shortcut='/']");
            if ($search.length) {
                event.preventDefault();
                $search.trigger("focus");
            }
        }
    });

    // after a failed submit, focus the error list so screen readers announce it
    $("#error-summary").trigger("focus");

    // "x / 100" counter under the title field
    $("input[data-counter]").each(function () {
        var $input = $(this);
        var max = Number($input.attr("maxlength"));
        var $counter = $('<span class="counter" aria-live="polite"></span>').insertAfter($input);
        function update() {
            var left = max - $input.val().length;
            $counter.text(left + " characters left").toggleClass("is-low", left <= 10);
        }
        $input.on("input", update);
        update();
    });

    // progress slider: show the % and hint the same rules PHP applies (100 % = completed etc.)
    var $progress = $("#field-progress");
    var $status = $("#field-status");
    function syncProgress(fromSlider) {
        var value = Number($progress.val());
        $("#progress-output").text(value + "%");
        if (fromSlider) {
            if (value === 100 && $status.val() !== "cancelled") {
                $status.val("completed");
            } else if (value > 0 && value < 100 && $status.val() === "pending") {
                $status.val("in progress");
            } else if (value < 100 && $status.val() === "completed") {
                $status.val("in progress");
            }
        }
    }
    $progress.on("input", function () { syncProgress(true); });
    $status.on("change", function () {
        if ($status.val() === "completed") {
            $progress.val(100);
        } else if ($status.val() === "pending") {
            $progress.val(0);
        }
        syncProgress(false);
    });

    // tags field: jQuery UI autocomplete on the existing tags, comma separated
    var $tags = $("#field-tags");
    if ($tags.length && $.fn.autocomplete) {
        var known = $tags.data("tags") || [];
        function lastTerm(value) {
            return value.split(/,\s*/).pop();
        }
        $tags.on("keydown", function (event) {
            if (event.key === "Tab" && $(this).autocomplete("instance").menu.active) {
                event.preventDefault();
            }
        }).autocomplete({
            minLength: 1,
            source: function (request, response) {
                var term = lastTerm(request.term).toLowerCase();
                var used = request.term.toLowerCase().split(/,\s*/);
                if (!term) {
                    response([]);
                    return;
                }
                response(known.filter(function (tag) {
                    return tag.indexOf(term) === 0 && used.indexOf(tag) === -1;
                }).slice(0, 8));
            },
            focus: function () { return false; },
            select: function (event, ui) {
                var parts = this.value.split(/,\s*/);
                parts.pop();
                parts.push(ui.item.value);
                parts.push("");
                this.value = parts.join(", ");
                return false;
            }
        });
    }
});
