function reacg_is_supported_embed_url(url) {
  if (!url) {
    return false;
  }
  return /^(https?:\/\/)?(www\.|m\.)?(youtube\.com|youtube-nocookie\.com|youtu\.be|vimeo\.com|player\.vimeo\.com)\/.+/i.test(
    url.trim(),
  );
}

function reacg_render_embed_tab(media_uploader, media_modal, images_ids) {
  const frameContent = media_modal.find(".media-frame-content");
  frameContent.html(
    '<div class="reacg-embed-wrapper">' +
      '<div class="reacg-embed-box">' +
      '<label class="reacg-embed-label" for="reacg-embed-url-input"></label>' +
      '<div class="reacg-embed-input-row">' +
      '<input type="url" id="reacg-embed-url-input" class="reacg-embed-url-input" />' +
      '<button type="button" class="button button-primary reacg-embed-fetch-btn"></button>' +
      '<span class="spinner reacg-embed-spinner"></span>' +
      "</div>" +
      '<div class="reacg-embed-error" style="display:none;"></div>' +
      '<div class="reacg-embed-preview" style="display:none;">' +
      '<div class="reacg-embed-preview-thumb"><img src="" alt="" /><span class="reacg-embed-provider-badge"></span></div>' +
      '<div class="reacg-embed-preview-info">' +
      '<div class="reacg-embed-preview-title"></div>' +
      '<div class="reacg-embed-preview-url"></div>' +
      "</div>" +
      "</div>" +
      "</div>" +
      "</div>",
  );

  frameContent.find(".reacg-embed-label").text(reacg.embed_url_label);
  frameContent
    .find("#reacg-embed-url-input")
    .attr("placeholder", reacg.embed_url_placeholder);
  frameContent.find(".reacg-embed-fetch-btn").text(reacg.embed_fetch_btn);

  const input = frameContent.find("#reacg-embed-url-input");
  const fetchBtn = frameContent.find(".reacg-embed-fetch-btn");
  const spinner = frameContent.find(".reacg-embed-spinner");
  const errorBox = frameContent.find(".reacg-embed-error");
  const previewBox = frameContent.find(".reacg-embed-preview");
  const insertBtn = media_modal.find(".media-button-select");

  function fetchEmbed() {
    const url = input.val().trim();
    errorBox.hide().text("");

    if (!reacg_is_supported_embed_url(url)) {
      errorBox.text(reacg.embed_invalid_url).show();
      return;
    }

    fetchBtn.attr("disabled", "disabled");
    spinner.addClass("is-active");

    jQuery.ajax({
      url: reacg.ajax_url,
      type: "POST",
      dataType: "json",
      data: {
        action: "reacg_fetch_embed",
        url: url,
      },
      success: function (response) {
        if (!response || !response.success || !response.data) {
          const msg =
            response && response.data && response.data.message
              ? response.data.message
              : reacg.embed_fetch_error;
          errorBox.text(msg).show();
          return;
        }

        const item = response.data;
        previewBox
          .find(".reacg-embed-preview-thumb img")
          .attr("src", item.thumbnail_url);
        previewBox
          .find(".reacg-embed-provider-badge")
          .text(item.provider ? item.provider.toUpperCase() : "VIDEO");
        previewBox.find(".reacg-embed-preview-title").text(item.title || "");
        previewBox.find(".reacg-embed-preview-url").text(item.source_url || "");
        previewBox.show();

        const selection = media_uploader.state().get("selection");
        selection.reset();
        selection.add([
          new wp.media.model.Attachment({
            id: item.id,
            title: item.title,
            sizes: { thumbnail: { url: item.thumbnail_url } },
            type: "embed",
            provider: item.provider,
            embed_url: item.embed_url,
          }),
        ]);

        insertBtn.removeAttr("disabled");
      },
      error: function (xhr) {
        let msg = reacg.embed_fetch_error;
        if (
          xhr &&
          xhr.responseJSON &&
          xhr.responseJSON.data &&
          xhr.responseJSON.data.message
        ) {
          msg = xhr.responseJSON.data.message;
        }
        errorBox.text(msg).show();
      },
      complete: function () {
        fetchBtn.removeAttr("disabled");
        spinner.removeClass("is-active");
      },
    });
  }

  fetchBtn.off("click").on("click", fetchEmbed);
  input.off("keydown").on("keydown", function (e) {
    if (e.key === "Enter") {
      e.preventDefault();
      fetchEmbed();
    }
  });
}

function reacg_add_embed_tab(media_uploader, images_ids) {
  const router = jQuery(".media-router");
  if (!router.length || router.find("#menu-item-reacg-embed").length) {
    return;
  }

  const tabBtn = jQuery("<button>", {
    type: "button",
    role: "tab",
    class: "media-menu-item",
    id: "menu-item-reacg-embed",
    "aria-selected": "false",
    tabindex: "-1",
    "data-type": "reacg-embed",
    text: reacg.embed_tab_title,
  });
  router.append(tabBtn);

  jQuery(document)
    .off("click.reacgEmbedTab", "#menu-item-reacg-embed")
    .on("click.reacgEmbedTab", "#menu-item-reacg-embed", function (e) {
      e.preventDefault();
      media_uploader.state().get("selection").reset();
      const media_modal = jQuery(this).closest(".media-modal-content");
      media_modal
        .find(".media-menu-item")
        .removeClass("active")
        .attr({ "aria-selected": false, tabindex: -1 });
      jQuery(this)
        .addClass("active")
        .attr("aria-selected", true)
        .removeAttr("tabindex");
      media_modal.find(".media-button-select").attr("disabled", "disabled");

      reacg_render_embed_tab(media_uploader, media_modal, images_ids);
    });
}

function reacg_open_embed_edit_modal(editButton, item) {
  const embedId = item.data("id");

  jQuery.ajax({
    url: reacg.ajax_url,
    type: "POST",
    dataType: "json",
    data: {
      action: "reacg_get_embed_item",
      id: embedId,
    },
    success: function (response) {
      if (!response || !response.success || !response.data) {
        return;
      }

      const data = response.data;
      const targetDoc =
        typeof reacg_get_top_document === "function"
          ? reacg_get_top_document()
          : document;
      const targetWin = targetDoc.defaultView || window;
      const $ = targetWin.jQuery || jQuery;

      const fakeAttachment = {
        get: function (key) {
          if (key === "id") return data.id || embedId;
          if (key === "type") return "embed";
          if (key === "hover_image_id") return data.hover_image_id || 0;
          if (key === "hover_image_url") return data.hover_image_url || "";
          if (key === "hover_image_format")
            return data.hover_image_format || "";
          if (key === "crop_position")
            return data.crop_position || "center center";
          return data[key] || "";
        },
        set: function (key, val) {
          if (typeof key === "object") {
            jQuery.extend(data, key);
          } else {
            data[key] = val;
          }
          return this;
        },
      };

      const providerLabel = data.provider
        ? data.provider.charAt(0).toUpperCase() + data.provider.slice(1)
        : "Video";
      const dimensions =
        data.width && data.height ? data.width + " x " + data.height : "";

      const coverUrl =
        item &&
        item.length &&
        item.find(".reacg_item_image img").attr("src") &&
        item.find(".reacg_item_image img").attr("src") !== reacg.no_image
          ? item.find(".reacg_item_image img").attr("src")
          : data.thumbnail_url || reacg.no_image;

      const modal = jQuery(
        "" +
          '<div class="reacg-modal reacg-attachment-modal reacg-embed-attachment-modal" style="display:none;">' +
          '<div class="reacg-modal-wrapper">' +
          '<div class="reacg-modal-content">' +
          '<div class="reacg-modal__header">' +
          "<h1>" +
          reacg_escape_html(reacg.edit) +
          "</h1>" +
          '<span class="reacg-modal-close"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M19 6.41 17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"></path></svg></span>' +
          "</div>" +
          '<div class="reacg-modal__body">' +
          '<div class="reacg-modal__layout">' +
          '<div class="reacg-modal__layout-content">' +
          '<div class="reacg-attachment-modal__preview reacg-embed-modal__preview">' +
          '<iframe src="' +
          reacg_escape_html(data.embed_url || "") +
          '" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe>' +
          "</div>" +
          '<div class="reacg-attachment-modal__details">' +
          "<p><strong>" +
          reacg_escape_html(reacg.embed_provider || "Provider") +
          ":</strong> " +
          reacg_escape_html(providerLabel) +
          "</p>" +
          (dimensions
            ? "<p><strong>" +
              reacg_escape_html(reacg.attachment_dimensions) +
              ":</strong> " +
              reacg_escape_html(dimensions) +
              "px</p>"
            : "") +
          (data.source_url
            ? '<p class="reacg-attachment-modal__edit-link"><a href="' +
              reacg_escape_html(data.source_url) +
              '" target="_blank" rel="noopener noreferrer">' +
              reacg_escape_html(data.source_url) +
              "</a></p>"
            : "") +
          "</div>" +
          (typeof reacg_crop_position_picker === "function"
            ? reacg_crop_position_picker()
            : "") +
          (typeof reacg_hover_image_picker === "function"
            ? reacg_hover_image_picker(fakeAttachment)
            : "") +
          (typeof reacg_image_converter_picker === "function"
            ? reacg_image_converter_picker()
            : "") +
          "</div>" +
          '<div class="reacg-modal__layout-content">' +
          '<div class="reacg-attachment-modal__field" data-setting="title"><label for="reacg-attachment-title">' +
          reacg_escape_html(reacg.attachment_title) +
          '</label><input type="text" id="reacg-attachment-title" class="reacg-attachment-modal__input" value="' +
          reacg_escape_html(data.title || "") +
          '" /></div>' +
          '<div class="reacg-attachment-modal__field" data-setting="caption"><label for="reacg-attachment-caption">' +
          reacg_escape_html(reacg.attachment_caption) +
          '</label><textarea id="reacg-attachment-caption" rows="3">' +
          reacg_escape_html(data.caption || "") +
          "</textarea></div>" +
          '<div class="reacg-attachment-modal__field" data-setting="alt"><label for="reacg-attachment-alt">' +
          reacg_escape_html(reacg.attachment_alt_text) +
          '</label><input type="text" id="reacg-attachment-alt" class="reacg-attachment-modal__input" value="' +
          reacg_escape_html(data.alt || "") +
          '" /></div>' +
          '<div class="reacg-attachment-modal__field" data-setting="description"><label for="reacg-attachment-description">' +
          reacg_escape_html(reacg.attachment_description) +
          '</label><textarea id="reacg-attachment-description" rows="4">' +
          reacg_escape_html(data.description || "") +
          "</textarea></div>" +
          '<div class="reacg-attachment-modal__field" data-setting="action_url"><label for="reacg-attachment-action-url">' +
          reacg_escape_html(reacg.attachment_action_url) +
          '</label><input type="url" id="reacg-attachment-action-url" class="reacg-attachment-modal__input" value="' +
          reacg_escape_html(data.action_url || "") +
          '" placeholder="https://example.com" /></div>' +
          '<div class="reacg-attachment-modal__field" data-setting="categories"><label for="reacg-attachment-categories">' +
          reacg_escape_html(reacg.attachment_categories || "Categories") +
          '</label><select id="reacg-attachment-categories" class="reacg_searchable_select reacg-attachment-categories" multiple="multiple" style="width: 100%;"></select></div>' +
          '<div class="reacg-attachment-modal__field reacg-hidden" data-setting="url"><input type="hidden" id="reacg-attachment-url" class="reacg-attachment-modal__input" value="' +
          reacg_escape_html(coverUrl) +
          '" /></div>' +
          "</div>" +
          "</div>" +
          '<div><p class="reacg-modal-error-note hidden"></p></div>' +
          "</div>" +
          '<div class="reacg-modal__footer"><div class="reacg-modal-buttons-wrapper"><span class="spinner"></span><button class="reacg-modal-button-save button button-primary button-large">' +
          reacg_escape_html(reacg.update) +
          "</button></div></div>" +
          "</div>" +
          "</div>" +
          "</div>",
      );

      $(targetDoc.body).append(modal);
      modal.css("display", "flex").show();

      modal
        .find(
          'input[name="reacg-attachment-crop-position"][value="' +
            (data.crop_position || "center center") +
            '"]',
        )
        .prop("checked", true);

      if (typeof reacg_bind_single_image_converter === "function") {
        reacg_bind_single_image_converter(modal, fakeAttachment, item);
      }
      if (typeof reacg_bind_hover_image_picker === "function") {
        reacg_bind_hover_image_picker(modal);
      }
      if (typeof reacg_add_ai_button_to === "function") {
        reacg_add_ai_button_to(modal.find(".reacg-modal__layout-content"));
      }

      const categoriesSelect = modal.find("#reacg-attachment-categories");
      const rawAssigned = Array.isArray(data.categories) ? data.categories : [];
      rawAssigned.forEach(function (cat) {
        if (!cat) return;
        const catId = String(cat.id || cat.name);
        categoriesSelect.append(new Option(cat.name, catId, true, true));
      });

      if ($.fn.select2 && typeof reacg_init_select2 === "function") {
        reacg_init_select2($, categoriesSelect, {
          tags: true,
          placeholder:
            reacg.attachment_categories_placeholder ||
            "Search or add categories...",
          dropdownParent: modal,
        });
      }

      jQuery.ajax({
        url: reacg.ajax_url,
        type: "POST",
        data: {
          action: "reacg_get_categories",
          [reacg.nonce]: reacg.nonce,
        },
        success: function (res) {
          if (res.success && Array.isArray(res.data)) {
            res.data.forEach(function (cat) {
              const catId = String(cat.id);
              if (
                !categoriesSelect.find('option[value="' + catId + '"]').length
              ) {
                categoriesSelect.append(
                  new Option(cat.name, catId, false, false),
                );
              }
            });
            if ($.fn.select2) {
              $(categoriesSelect).trigger("change");
            }
          }
        },
      });

      const closeModal = function () {
        modal.remove();
      };

      modal.find(".reacg-modal-close").on("click", closeModal);
      modal.on("click", function (e) {
        if (e.target === this) {
          closeModal();
        }
      });
      modal.find(".reacg-modal-wrapper").on("click", function (e) {
        e.stopPropagation();
      });

      modal.find(".reacg-modal-button-save").on("click", function () {
        const saveButton = $(this);
        const spinner = saveButton
          .closest(".reacg-modal-buttons-wrapper")
          .find("> .spinner")
          .first();
        const errorNoteCont = modal.find(".reacg-modal-error-note");

        errorNoteCont.addClass("hidden").empty();
        saveButton.attr("disabled", true);
        spinner.addClass("is-active");

        jQuery.ajax({
          url: reacg.ajax_url,
          type: "POST",
          dataType: "json",
          data: {
            action: "reacg_update_embed_item",
            id: embedId,
            title: modal.find("#reacg-attachment-title").val(),
            caption: modal.find("#reacg-attachment-caption").val(),
            alt: modal.find("#reacg-attachment-alt").val(),
            description: modal.find("#reacg-attachment-description").val(),
            action_url: modal.find("#reacg-attachment-action-url").val(),
            crop_position: modal
              .find('input[name="reacg-attachment-crop-position"]:checked')
              .val(),
            hover_image_id:
              modal.find("#reacg-attachment-hover-image-id").val() || "0",
            categories: categoriesSelect.val() || [],
          },
          success: function (res) {
            if (!res || !res.success || !res.data) {
              const msg =
                res && res.data && res.data.message
                  ? res.data.message
                  : reacg.embed_fetch_error;
              errorNoteCont.text(msg).removeClass("hidden");
              return;
            }
            item.find(".reacg_item_image").attr("title", res.data.title || "");
            const galleryItemsContainer = item.closest(".reacg_items");
            if (typeof reacg_save_images === "function") {
              reacg_save_images(galleryItemsContainer);
            }
            closeModal();
          },
          error: function (xhr) {
            let msg = reacg.embed_fetch_error;
            if (
              xhr &&
              xhr.responseJSON &&
              xhr.responseJSON.data &&
              xhr.responseJSON.data.message
            ) {
              msg = xhr.responseJSON.data.message;
            }
            errorNoteCont.text(msg).removeClass("hidden");
          },
          complete: function () {
            saveButton.removeAttr("disabled");
            spinner.removeClass("is-active");
          },
        });
      });
    },
    complete: function () {
      editButton.removeAttr("disabled");
    },
  });
}

function reacg_create_embed_attachment_adapter(embedId, initialThumb) {
  const defaultThumb = initialThumb || reacg.no_image;
  const state = {
    id: embedId,
    type: "embed",
    title: "",
    caption: "",
    alt: "",
    description: "",
    action_url: "",
    exif: "",
    crop_position: "center center",
    hover_image_id: 0,
    hover_image_url: "",
    categories: [],
    url: defaultThumb,
    sizes: {
      thumbnail: { url: defaultThumb },
      full: { url: defaultThumb },
    },
    width: 1280,
    height: 720,
    filename: embedId,
    mime: "image/jpeg",
    compat: {},
  };

  function applyServerData(data) {
    if (!data) return;
    const thumb =
      data.thumbnail_url && data.thumbnail_url !== reacg.no_image
        ? data.thumbnail_url
        : defaultThumb;
    jQuery.extend(state, {
      id: data.id || embedId,
      type: "embed",
      title: data.title || "",
      caption: data.caption || "",
      alt: data.alt || "",
      description: data.description || "",
      action_url: data.action_url || "",
      crop_position: data.crop_position || "center center",
      hover_image_id: data.hover_image_id || 0,
      hover_image_url: data.hover_image_url || "",
      hover_image_format: data.hover_image_format || "",
      video_cover_url: thumb,
      video_cover_format: data.video_cover_format || "",
      video_cover_mime: data.video_cover_mime || "",
      categories: Array.isArray(data.categories) ? data.categories : [],
      url: thumb,
      sizes: {
        thumbnail: { url: thumb },
        full: { url: thumb },
      },
      width: data.width || 1280,
      height: data.height || 720,
      filename:
        (data.provider ? data.provider + "-" : "") + (data.video_id || embedId),
      provider: data.provider || "",
      embed_url: data.embed_url || "",
      source_url: data.source_url || "",
      compat: {
        action_url: data.action_url || "",
        crop_position: data.crop_position || "center center",
        hover_image_id: data.hover_image_id || 0,
      },
    });
  }

  return {
    attributes: state,
    get: function (key) {
      return state[key];
    },
    set: function (key, val) {
      if (typeof key === "object") {
        jQuery.extend(state, key);
      } else {
        state[key] = val;
      }
      this.attributes = state;
      return this;
    },
    fetch: function () {
      const dfd = jQuery.Deferred();
      jQuery.ajax({
        url: reacg.ajax_url,
        type: "POST",
        dataType: "json",
        data: {
          action: "reacg_get_embed_item",
          id: embedId,
        },
        success: function (res) {
          if (res && res.success && res.data) {
            applyServerData(res.data);
          }
          dfd.resolve(state);
        },
        error: function (err) {
          dfd.reject(err);
        },
      });
      return dfd.promise();
    },
    save: function (coreChanges) {
      const dfd = jQuery.Deferred();
      const payload = {
        action: "reacg_update_embed_item",
        id: embedId,
      };
      if (coreChanges && coreChanges.hasOwnProperty("title")) {
        payload.title = coreChanges.title;
      }
      if (coreChanges && coreChanges.hasOwnProperty("caption")) {
        payload.caption = coreChanges.caption;
      }
      if (coreChanges && coreChanges.hasOwnProperty("alt")) {
        payload.alt = coreChanges.alt;
      }
      if (coreChanges && coreChanges.hasOwnProperty("description")) {
        payload.description = coreChanges.description;
      }

      jQuery.ajax({
        url: reacg.ajax_url,
        type: "POST",
        dataType: "json",
        data: payload,
        success: function (res) {
          if (res && res.success && res.data) {
            applyServerData(res.data);
          }
          dfd.resolve(state);
        },
        error: function (err) {
          dfd.reject(err);
        },
      });
      return dfd.promise();
    },
    saveCompat: function (compatChanges) {
      const dfd = jQuery.Deferred();
      const attCompat =
        compatChanges &&
        compatChanges.attachments &&
        compatChanges.attachments[embedId]
          ? compatChanges.attachments[embedId]
          : {};
      const payload = {
        action: "reacg_update_embed_item",
        id: embedId,
      };
      if (attCompat.hasOwnProperty("action_url")) {
        payload.action_url = attCompat.action_url;
      }
      if (attCompat.hasOwnProperty("crop_position")) {
        payload.crop_position = attCompat.crop_position;
      }
      if (attCompat.hasOwnProperty("hover_image_id")) {
        payload.hover_image_id = attCompat.hover_image_id;
      }
      if (attCompat.hasOwnProperty("regallery_categories")) {
        payload.categories = Array.isArray(attCompat.regallery_categories)
          ? attCompat.regallery_categories
          : [];
      }

      jQuery.ajax({
        url: reacg.ajax_url,
        type: "POST",
        dataType: "json",
        data: payload,
        success: function (res) {
          if (res && res.success && res.data) {
            applyServerData(res.data);
          }
          dfd.resolve(state);
        },
        error: function (err) {
          dfd.reject(err);
        },
      });
      return dfd.promise();
    },
  };
}
