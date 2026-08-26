/**
 * Use Ilyes - Activity Reactions JS
 */
(function ($) {
  "use strict";

  $(document).ready(function () {
    if (typeof useIlyesReactions === "undefined") {
      return;
    }

    $(document).on("click", ".use-ilyes-reaction-option", function (e) {
      e.preventDefault();

      if (!useIlyesReactions.isLoggedIn) {
        alert("يرجى تسجيل الدخول للتفاعل مع المنشورات.");
        return;
      }

      const $option = $(this);
      const reaction = $option.data("reaction");
      const $container = $option.closest(".use-ilyes-reactions-container");
      const activityId = $container.data("activity-id");
      const $mainBtn = $container.find(".use-ilyes-reaction-btn");

      // Post via REST API
      $.ajax({
        url: useIlyesReactions.rootUrl + "activity/" + activityId + "/react",
        method: "POST",
        beforeSend: function (xhr) {
          xhr.setRequestHeader("X-WP-Nonce", useIlyesReactions.restNonce);
        },
        data: {
          reaction: reaction,
        },
        success: function (res) {
          if (res.success && res.data) {
            const data = res.data;
            const currentReaction = data.current_reaction;
            let total = 0;
            if (data.counts) {
              for (const key in data.counts) {
                total += parseInt(data.counts[key], 10);
              }
            }

            if (currentReaction && useIlyesReactions.emojis[currentReaction]) {
              $mainBtn.addClass("has-reacted");
              $mainBtn.find(".reaction-icon").text(useIlyesReactions.emojis[currentReaction].icon);
              $mainBtn.find(".reaction-label").text(useIlyesReactions.emojis[currentReaction].label);
              $container.find(".use-ilyes-reaction-option").removeClass("active");
              $container.find(`.use-ilyes-reaction-option[data-reaction="${currentReaction}"]`).addClass("active");
            } else {
              $mainBtn.removeClass("has-reacted");
              $mainBtn.find(".reaction-icon").text("👍");
              $mainBtn.find(".reaction-label").text("تفاعل");
              $container.find(".use-ilyes-reaction-option").removeClass("active");
            }

            let $badge = $mainBtn.find(".reaction-total-badge");
            if (total > 0) {
              if (!$badge.length) {
                $mainBtn.append(`<span class="reaction-total-badge">${total}</span>`);
              } else {
                $badge.text(total);
              }
            } else {
              $badge.remove();
            }
          }
        },
        error: function () {
          // Fallback to AJAX
          $.post(
            useIlyesReactions.ajaxUrl,
            {
              action: "use_ilyes_toggle_reaction",
              nonce: useIlyesReactions.nonce,
              activity_id: activityId,
              reaction: reaction,
            },
            function (res) {
              if (res.success && res.data) {
                location.reload();
              }
            }
          );
        },
      });
    });
  });
})(jQuery);
