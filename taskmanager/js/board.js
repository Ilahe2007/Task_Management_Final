// Drag and drop on the board (jQuery UI Sortable).
// The new status is POSTed to task_action.php, PHP checks the rules, saves and
// answers with the new column counts. If PHP says no, the card jumps back.
// (tested on Chrome and Firefox, not sure about Safari)

$(function () {
    var $board = $(".board");
    var csrf = $board.data("csrf");
    var $toast = $(".toast");
    var toastTimer;

    function showToast(message, isError) {
        clearTimeout(toastTimer);
        $toast.text(message).toggleClass("is-error", !!isError).prop("hidden", false);
        toastTimer = setTimeout(function () { $toast.prop("hidden", true); }, 3000);
    }

    function refreshEmpty() {
        $(".board-column").each(function () {
            var empty = $(this).find(".card").length === 0;
            $(this).find(".column-empty").prop("hidden", !empty);
        });
    }

    function updateCard($card, task) {
        var slug = task.status.replace(" ", "-");
        $card.find(".progress").attr("class", "progress status-" + slug).attr("aria-valuenow", task.progress)
            .find("span").css("width", task.progress + "%");
        $card.find(".progress-value").text(task.progress + "%");
        $card.find(".card-move select").val(task.status);
        if (task.status === "completed" || task.status === "cancelled") {
            $card.removeClass("is-overdue");
        }
    }

    $(".card-list").sortable({
        connectWith: ".card-list",
        items: "> .card",
        placeholder: "card-placeholder",
        forcePlaceholderSize: true,
        cancel: "a, select, button, input",
        tolerance: "pointer",
        over: function () { $(this).addClass("is-target"); },
        out: function () { $(this).removeClass("is-target"); },
        stop: function () { $(".card-list").removeClass("is-target"); refreshEmpty(); },
        receive: function (event, ui) {
            var $list = $(this);
            var $card = ui.item;
            var $sender = ui.sender;
            $.ajax({
                url: "task_action.php",
                method: "POST",
                dataType: "json",
                headers: { "X-Requested-With": "XMLHttpRequest" },
                data: { csrf: csrf, action: "status", id: $card.data("id"), status: $list.data("status") }
            }).done(function (data) {
                $.each(data.counts, function (status, count) {
                    $('[data-count="' + status + '"]').text(count);
                });
                updateCard($card, data.task);
                showToast(data.message, false);
            }).fail(function (xhr) {
                $sender.sortable("cancel");
                refreshEmpty();
                var message = (xhr.responseJSON && xhr.responseJSON.message) || "The change could not be saved.";
                showToast(message, true);
            });
        }
    });
});
