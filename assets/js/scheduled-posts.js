/**
 * Use Ilyes - Independent Scheduled Posts Handler
 */
(function ($) {
  "use strict";

  $(document).ready(function () {
    if (typeof useIlyesSchedule === "undefined") {
      return;
    }

    // Append schedule modal to body if not already present
    if (!$("#use-ilyes-schedule-modal").length) {
      $("body").append(`
				<div id="use-ilyes-schedule-modal" style="display:none; position:fixed; z-index:999999; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.5); align-items:center; justify-content:center;">
					<div style="background:#fff; border-radius:12px; padding:24px; max-width:400px; width:90%; box-shadow:0 10px 25px rgba(0,0,0,0.2); font-family:inherit;">
						<h3 style="margin-top:0; font-size:18px; font-weight:700;">${useIlyesSchedule.i18n.scheduleTitle}</h3>
						<p style="font-size:13px; color:#666;">حدد الوقت والتاريخ الذي ترغب في نشر المنشور فيه تلقائياً:</p>
						<div style="margin:16px 0;">
							<input type="datetime-local" id="use-ilyes-scheduled-datetime" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px; font-size:14px;" />
						</div>
						<div style="display:flex; justify-content:flex-end; gap:8px;">
							<button type="button" id="use-ilyes-cancel-modal-btn" class="button" style="border-radius:6px;">إلغاء</button>
							<button type="button" id="use-ilyes-confirm-schedule-btn" class="button button-primary" style="border-radius:6px; background:#4338ca; border-color:#4338ca;">تأكيد الجدولة</button>
						</div>
					</div>
				</div>
			`);
    }

    // Trigger schedule modal
    $(document).on("click", ".use-ilyes-btn-schedule-post", function (e) {
      e.preventDefault();
      $("#use-ilyes-schedule-modal").css("display", "flex");
    });

    $(document).on("click", "#use-ilyes-cancel-modal-btn", function (e) {
      e.preventDefault();
      $("#use-ilyes-schedule-modal").hide();
    });

    // Handle Confirm Schedule
    $(document).on("click", "#use-ilyes-confirm-schedule-btn", function (e) {
      e.preventDefault();
      const $btn = $(this);
      const scheduledAt = $("#use-ilyes-scheduled-datetime").val();

      // Find content from active BuddyBoss / BuddyPress post form
      let content = "";
      const $whatsNew = $("#whats-new");
      if ($whatsNew.length) {
        content = $whatsNew.val();
      }

      if (!content || !content.trim()) {
        alert("يرجى كتابة نص المنشور أولاً في الصندوق المخصص.");
        $("#use-ilyes-schedule-modal").hide();
        return;
      }

      if (!scheduledAt) {
        alert("يرجى اختيار تاريخ ووقت الجدولة.");
        return;
      }

      $btn.prop("disabled", true).text("جاري الحفظ...");

      $.post(
        useIlyesSchedule.ajaxUrl,
        {
          action: "use_ilyes_schedule_activity_post",
          nonce: useIlyesSchedule.nonce,
          content: content,
          scheduled_at: scheduledAt,
        },
        function (res) {
          $btn.prop("disabled", false).text("تأكيد الجدولة");
          if (res.success) {
            alert(res.data.message || useIlyesSchedule.i18n.success);
            $("#use-ilyes-schedule-modal").hide();
            if ($whatsNew.length) {
              $whatsNew.val("");
            }
          } else {
            alert(res.data.message || "حدث خطأ");
          }
        }
      ).fail(function () {
        $btn.prop("disabled", false).text("تأكيد الجدولة");
        alert("حدث خطأ في الاتصال بالخادم.");
      });
    });
  });
})(jQuery);
