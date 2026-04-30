/**
 * Dify Knowledge Sender - 管理画面JavaScript
 *
 * タブ切替、テキスト送信（Ajax）、CSVファイル送信（Ajax FormData）を処理する。
 * グローバル変数 dksAdmin（wp_localize_scriptで注入）からajaxUrlとnonceを取得。
 */
(function ($) {
  "use strict";

  $(document).ready(function () {
    // =====================================
    // タブ切替処理
    // nav-tab クリックで対応するタブコンテンツを表示/非表示する
    // =====================================
    $(".dks-tabs .nav-tab").on("click", function (e) {
      e.preventDefault();

      var tabId = $(this).data("tab");

      // タブのアクティブ状態を切替
      $(".dks-tabs .nav-tab").removeClass("nav-tab-active");
      $(this).addClass("nav-tab-active");

      // コンテンツの表示切替
      $(".dks-tab-content").hide();
      $("#" + tabId).show();

      // 結果表示をリセット
      $("#dks-result").hide().empty();
    });

    // =====================================
    // テキスト送信フォーム
    // =====================================
    $("#dks-text-form").on("submit", function (e) {
      e.preventDefault();

      var $form = $(this);
      var $submit = $("#dks-text-submit");
      var $spinner = $("#dks-text-spinner");
      var documentName = $("#dks-text-name").val().trim();
      var text = $("#dks-text-content").val().trim();

      // フロントバリデーション
      if (!documentName) {
        showResult("error", "ドキュメント名を入力してください。");
        return;
      }
      if (!text) {
        showResult("error", "テキストを入力してください。");
        return;
      }

      // 送信中のUI状態
      $submit.prop("disabled", true);
      $spinner.addClass("is-active");
      $("#dks-result").hide();

      $.ajax({
        url: dksAdmin.ajaxUrl,
        type: "POST",
        data: {
          action: "dks_send_text",
          nonce: dksAdmin.nonce,
          document_name: documentName,
          text: text,
        },
        success: function (response) {
          if (response.success) {
            showResult("success", response.data.message);
            $form[0].reset();
          } else {
            showResult("error", response.data.message);
          }
        },
        error: function () {
          showResult("error", "通信エラーが発生しました。再度お試しください。");
        },
        complete: function () {
          $submit.prop("disabled", false);
          $spinner.removeClass("is-active");
        },
      });
    });

    // =====================================
    // CSVファイル送信フォーム
    // FormDataを使ってmultipartで送信する
    // =====================================
    $("#dks-file-form").on("submit", function (e) {
      e.preventDefault();

      var $submit = $("#dks-file-submit");
      var $spinner = $("#dks-file-spinner");
      var fileInput = $("#dks-csv-file")[0];

      // ファイル選択チェック
      if (!fileInput.files || !fileInput.files[0]) {
        showResult("error", "CSVファイルを選択してください。");
        return;
      }

      var file = fileInput.files[0];

      // CSV形式チェック
      if (!file.name.toLowerCase().endsWith(".csv")) {
        showResult("error", "CSVファイルのみアップロード可能です。");
        return;
      }

      // ファイルサイズチェック（15MB）
      if (file.size > 15 * 1024 * 1024) {
        showResult("error", "ファイルサイズが15MBを超えています。");
        return;
      }

      // FormData構築
      var formData = new FormData();
      formData.append("action", "dks_send_file");
      formData.append("nonce", dksAdmin.nonce);
      formData.append("csv_file", file);

      // 送信中のUI状態
      $submit.prop("disabled", true);
      $spinner.addClass("is-active");
      $("#dks-result").hide();

      $.ajax({
        url: dksAdmin.ajaxUrl,
        type: "POST",
        data: formData,
        processData: false,
        contentType: false,
        success: function (response) {
          if (response.success) {
            showResult("success", response.data.message);
            fileInput.value = "";
          } else {
            showResult("error", response.data.message);
          }
        },
        error: function () {
          showResult("error", "通信エラーが発生しました。再度お試しください。");
        },
        complete: function () {
          $submit.prop("disabled", false);
          $spinner.removeClass("is-active");
        },
      });
    });

    // =====================================
    // 結果表示ヘルパー
    // =====================================
    function showResult(type, message) {
      var cssClass =
        type === "success" ? "notice-success" : "notice-error";
      $("#dks-result")
        .html(
          '<div class="notice ' +
            cssClass +
            ' is-dismissible"><p>' +
            escHtml(message) +
            "</p></div>"
        )
        .show();
    }

    /**
     * HTMLエスケープ（XSS防止）
     */
    function escHtml(str) {
      var div = document.createElement("div");
      div.appendChild(document.createTextNode(str));
      return div.innerHTML;
    }
  });
})(jQuery);
