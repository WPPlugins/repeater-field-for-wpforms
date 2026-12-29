(function ($) {
    "use strict";
    var BASE = 1000000, TEMPLATE = 999;
    var ADD = ".wpforms-repeater-field-button-add", REMOVE = ".repeater-field-header-acctions-remove", TOGGLE = ".repeater-field-header-acctions-toogle";
    /** The number of a field in a row: field 3 in row 2 is 1003002. The server counts in the same way. */
    function cloneId(id, row) {
        return BASE + Number(id) * 1000 + Number(row);
    }
    function rows(box) {
        return box.find("> .repeater-field-warp-item > .repeater-field-item");
    }
    function fields(box) {
        return String(box.attr("data-fields") || "").split(",").filter(Boolean);
    }
    function save(box) {
        var numbers = rows(box).map(function () { return $(this).attr("data-row"); }).get();
        box.find("> .wpforms-field-repeater-data").val(numbers.join(","));
        rows(box).each(function (i) { $(this).find(".repeater-field-header-count").first().text(i + 1); });
        var mapped = !!box.attr("data-map");
        box.find(ADD).toggleClass("hidden", mapped || numbers.length >= Number(box.attr("data-limit")));
        rows(box).find(REMOVE).closest("li").toggleClass("hidden", mapped || numbers.length <= Number(box.attr("data-min")));
    }
    /** Conditional logic of WPForms Pro: the rules of a field, for the field of this row. */
    function addRules(box, row) {
        var form = box.closest("form").data("formid"), all = window.wpforms_conditional_logic && window.wpforms_conditional_logic[form], ids = fields(box);
        if (!all) {
            return;
        }
        ids.forEach(function (id) {
            if (!all[id]) {
                return;
            }
            var rule = JSON.parse(JSON.stringify(all[id]));
            $.each(rule.logic, function (g, group) {
                $.each(group, function (r, one) {
                    if (ids.indexOf(String(one.field)) > -1) {
                        one.field = String(cloneId(one.field, row));
                    }
                });
            });
            all[cloneId(id, row)] = rule;
        });
    }
    /** Settings of a date or time field that a website adds with its own script: window.wpforms_12_3 */
    function copySettings(box, row) {
        var form = box.closest("form").data("formid");
        fields(box).forEach(function (id) {
            var settings = window["wpforms_" + form + "_" + id];
            if (settings) {
                window["wpforms_" + form + "_" + cloneId(id, row)] = settings;
            }
        });
    }
    function richText(row, box, number) {
        if (!window.tinyMCEPreInit || !window.tinymce) {
            return;
        }
        row.find(".wp-editor-area").each(function () {
            var id = this.id, from = id.replace(/(\d+)(?=\D*$)/, function (n) { return Number(n) - number + TEMPLATE; });
            var mce = window.tinyMCEPreInit.mceInit, qt = window.tinyMCEPreInit.qtInit;
            if (!mce[from]) {
                return;
            }
            mce[id] = $.extend({}, mce[from], { selector: "#" + id, body_class: String(mce[from].body_class || "").replace(from, id) });
            qt[id] = $.extend({}, qt[from], { id: id });
            window.quicktags && window.quicktags(qt[id]);
            $(this).css("visibility", "initial");
            window.tinymce.EditorManager.execCommand("mceAddEditor", true, id);
        });
    }
    /** What WPForms does with the fields when the page opens, now for a new row. */
    function start(row, box, number) {
        var w = window.wpforms || {}, call = function (name) {
            if (typeof w[name] === "function") {
                w[name](row);
            }
        };
        row.find(".wpforms-field-number-slider input").each(function () {
            var hint = $(this).siblings(".wpforms-field-number-slider-hint"), text = hint.data("hint");
            if (text) {
                hint.html(String(text).split("{value}").join("<b>" + Number(this.value) + "</b>"));
            }
        });
        ["loadDatePicker", "loadTimePicker", "loadChoicesJS", "loadInputMask", "loadValidationGroups"].forEach(call);
        if (window.WPFormsPhoneField && window.WPFormsPhoneField.loadSmartField) {
            window.WPFormsPhoneField.loadSmartField(row);
        } else if (row.find(".wpforms-smart-phone-field").length) {
            call("loadSmartPhoneField"); // Older versions of WPForms.
        }
        if (window.WPFormsTextLimit && window.WPFormsTextLimit.initHint) {
            window.WPFormsTextLimit.initHint('[id="' + row.find(".container-repeater-field").attr("id") + '"]');
        }
        richText(row, box, number);
        if (window.wpformsModernFileUpload && row.find(".wpforms-uploader").length) {
            // WPForms only offers to prepare its upload fields when the page is ready. This runs that part alone, now.
            window.wpformsModernFileUpload.init();
            var waiting = ($._data(document, "events") || {}).wpformsReady || [], last = waiting[waiting.length - 1];
            if (last) {
                $(document).off("wpformsReady", last.handler);
                // It also adds these to all upload fields of the page again.
                $(".dropzone-input").off("focus blur keypress");
                $(".wpforms-uploader").off("click");
                last.handler.call(document);
            }
        }
    }
    function freeNumber(box) {
        var used = rows(box).map(function () { return Number($(this).attr("data-row")); }).get(), last = Number(box.data("lastRow")) || Math.max.apply(null, [0].concat(used));
        for (var n = last + 1; n < TEMPLATE; n++) {
            if (used.indexOf(n) < 0) {
                return n;
            }
        }
        for (n = 1; n < TEMPLATE && used.indexOf(n) > -1;) {
            n++;
        }
        return n;
    }
    function refresh(form) {
        var w = window.wpforms || {};
        if (typeof w.amountTotalCalc === "function" && form.find(".wpforms-payment-total").length) {
            w.amountTotal(form, false);
        }
        if (window.wpformsconditionals) {
            window.wpformsconditionals.processConditionals(form, false);
        }
    }
    function add(box, quiet) {
        if (rows(box).length >= Number(box.attr("data-limit"))) {
            return null;
        }
        var template = box.find("> .wpforms-repeater-template")[0];
        if (!template) {
            return null;
        }
        var number = freeNumber(box), html = template.innerHTML;
        box.data("lastRow", number);
        fields(box).forEach(function (id) {
            html = html.replace(new RegExp("(^|[^0-9])" + cloneId(id, TEMPLATE) + "(?![0-9])", "g"), "$1" + cloneId(id, number));
        });
        var row = $($.parseHTML($.trim(html), document, true)).filter(".repeater-field-item");
        row.attr("data-row", number).find("> .repeater-field-content > .container-repeater-field").attr({ "data-id": number, id: "wpforms-repeater-row-" + box.closest("form").data("formid") + "-" + cloneId(fields(box)[0] || 0, number) });
        addRules(box, number);
        copySettings(box, number);
        box.find("> .repeater-field-warp-item").append(row);
        save(box);
        start(row, box, number);
        if (!quiet) {
            refresh(box.closest("form"));
        }
        // Other plugins prepare their fields in the new row.
        $(document).trigger("done_load_repeater", [row]);
        return row;
    }
    function remove(box, row) {
        if (window.tinymce) {
            row.find(".wp-editor-area").each(function () { window.tinymce.EditorManager.execCommand("mceRemoveEditor", true, this.id); });
        }
        row.remove();
        save(box);
        refresh(box.closest("form"));
        $(document).trigger("yeeaddons_repeater_removed", [box]);
    }
    /** The field that says how many rows there are. */
    function mapInput(box) {
        return box.closest("form").find('[name="wpforms[fields][' + box.attr("data-map") + ']"], [name="wpforms[fields][' + box.attr("data-map") + '][]"]');
    }
    function follow(box) {
        var input = mapInput(box), value = input.is(":radio, :checkbox") ? input.filter(":checked").val() : input.val();
        var found = /\d+/.exec($.isArray(value) ? value[0] || "" : value || ""), want = found ? Number(found[0]) : Number(box.attr("data-min"));
        want = Math.min(want, Number(box.attr("data-limit")));
        while (rows(box).length > want) {
            rows(box).last().remove();
        }
        while (rows(box).length < want && add(box, true)) {
            // One row after the other.
        }
        save(box);
        refresh(box.closest("form"));
        $(document).trigger("yeeaddons_repeater_removed", [box]);
    }
    /** On the repeater itself: other repeater plugins use the same class names and listen on the page. */
    function listen(box) {
        box.on("click", ADD, function (e) {
            e.preventDefault();
            e.stopPropagation();
            var row = add(box);
            if (row) {
                row.find("input, select, textarea").filter(":visible").first().trigger("focus");
            }
        }).on("click", REMOVE, function (e) {
            e.preventDefault();
            e.stopPropagation();
            if (!box.attr("data-map") && rows(box).length > Number(box.attr("data-min"))) {
                remove(box, $(this).closest(".repeater-field-item"));
            }
        }).on("click", TOGGLE, function (e) {
            e.preventDefault();
            e.stopPropagation();
            toggle($(this), $(this).attr("aria-expanded") === "false");
        }).on("keydown", ADD + "," + REMOVE + "," + TOGGLE, function (e) {
            if (e.key === " " || (e.key === "Enter" && !$(this).is("a"))) {
                e.preventDefault();
                $(this).trigger("click");
            }
        });
    }
    function setup(box) {
        if (box.data("repeaterReady")) {
            return;
        }
        box.data("repeaterReady", true);
        listen(box);
        rows(box).each(function () {
            var number = Number($(this).attr("data-row"));
            addRules(box, number);
            copySettings(box, number);
        });
        save(box);
        if (box.attr("data-map")) {
            box.closest("form").on("change input", '[name^="wpforms[fields][' + box.attr("data-map") + ']"]', function () { follow(box); });
            follow(box);
        }
    }
    function setupAll() {
        $(".repeater-field-warp-item-data").each(function () { setup($(this)); });
    }
    function toggle(button, open) {
        var row = button.closest(".repeater-field-item"), content = row.find("> .repeater-field-content");
        button.toggleClass("icon-down-open", open).toggleClass("icon-up-open", !open).attr("aria-expanded", String(open));
        row.find("> .repeater-field-header").toggleClass("repeater-content-show", !open);
        content.stop(true, true)[open ? "slideDown" : "slideUp"](200);
    }
    /** A mistake in a closed row would not be seen. */
    function openErrors(form) {
        setTimeout(function () {
            form.find(".repeater-field-item").has("label.wpforms-error, em.wpforms-error, .wpforms-field.wpforms-has-error").each(function () {
                var button = $(this).find(TOGGLE).first();
                if (button.attr("aria-expanded") === "false") {
                    toggle(button, true);
                }
            });
        }, 50);
    }
    $(document)
        .on("invalid-form.validate wpformsAjaxSubmitFailed", ".wpforms-form", function () { openErrors($(this)); })
        .on("click", ".wpforms-submit, .wpforms-page-next", function () { openErrors($(this).closest("form")); })
        .on("elementor/popup/show", function () { setTimeout(setupAll, 0); });
    // Rows that are in the page from the start get ready together with the other fields of WPForms.
    $(setupAll);
    window.wpformsRepeater = { cloneId: cloneId, originalId: function (id) { return Number(id) > BASE ? Math.floor((Number(id) - BASE) / 1000) : 0; } };
})(jQuery);
