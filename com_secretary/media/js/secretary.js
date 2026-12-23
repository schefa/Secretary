// Global Objects
var Secretary = {
    Helpers: {},
};

// Auxiliary functions
Secretary.Helpers = {
    htmlEntities: function (str) {
        return String(str).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;");
    },

    stripslashes: function (str) {
        return (str + "").replace(/\\(.?)/g, function (s, n1) {
            switch (n1) {
                case "\\":
                    return "\\";
                case "0":
                    return "\u0000";
                case "":
                    return "";
                default:
                    return n1;
            }
        });
    },

    cleanJSONbreaks: function (str) {
        return str.replace(/BREAK/g, "\n");
    },

    /**
     * Shows one result of an autocomplete: its title and the lines below it,
     * without the empty ones (a contact may have no address).
     * As text: these are names and titles somebody typed.
     */
    suggestion: function (ul, title, lines) {
        var result = jQuery("<div>").append(jQuery('<div class="ui-menuitem-value">').text(title));
        jQuery.each(lines || [], function (i, line) {
            if (String(line).trim() !== "") {
                result.append(jQuery('<div class="ui-menuitem-sub">').text(line));
            }
        });
        return jQuery("<li>").append(result).appendTo(ul);
    },

    /**
     * The address line of a contact or location
     */
    address: function (item) {
        return (item.street ? item.street + ", " : "") + item.zip + " " + item.location;
    },
};

var chosenSubject = {};

// Global Function to print and activate Fields
Secretary.printFields = function (fields) {
    jQuery(document).ready(readyFn);
    function readyFn() {
        return Secretary.Fields(fields);
    }
};

(function ($, Secretary) {
    $(document).ready(readyFn);

    function readyFn() {
        Secretary.Fields = function (fields) {
            /**
             * Add a field as filled out HTML
             */
            function addField(id, hard, title, box, description) {
                var counter = $("#field-add").attr("counter");
                var html = $(".field-item:first").html();
                html = html.replace(/##values##/g, Secretary.Helpers.stripslashes(box));
                html = html.replace(/##counter##/g, counter);
                html = html.replace(/##id##/g, id);
                html = html.replace(/##hard##/g, hard);
                html = html.replace(/##title##/g, title);
                html = html.replace(/##description##/g, description);
                var parent = $('<div class="field-item ' + hard + '">' + html + "</div>");
                if (description.length < 1) parent.find(".tooltip-toggle").remove();
                parent.appendTo(".fields-items").show();
                $("#field-add").attr("counter", parseInt(counter) + 1);
            }

            /**
             * Click Event
             * Adds a new field
             */
            $("#field-add").click(function () {
                var id = $("#getfields").val();
                var ext = $("#getfields").data("ext");
                getFieldObject(id, ext, undefined, function (json) {
                    if (json)
                        addField(
                            json.id,
                            json.hard,
                            Secretary.Helpers.htmlEntities(json.title),
                            json.box,
                            json.description,
                        );
                });
                return false;
            });

            /**
             * Run through all fields, get JSON data and create HTML.
             * Fields are fetched and added one at a time (rather than in
             * parallel) so they end up in the .fields-items list in the same
             * order they were defined, regardless of AJAX response timing.
             */
            function printFields(fields) {
                var ext = $("#getfields").data("ext");
                var queue = [];

                for (var i in fields) {
                    if (fields.hasOwnProperty(i)) {
                        for (var key in fields[i]) {
                            if (typeof fields[i][key][0] !== "undefined") {
                                queue.push({
                                    id: fields[i][key][0],
                                    title: fields[i][key][1],
                                    standard: fields[i][key][2],
                                });
                            }
                        }
                    }
                }

                function next() {
                    if (queue.length < 1) return;
                    var field = queue.shift();
                    getFieldObject(field.id, ext, field.standard, function (json) {
                        if (json !== null) {
                            addField(
                                json.id,
                                json.hard,
                                Secretary.Helpers.htmlEntities(field.title),
                                Secretary.Helpers.cleanJSONbreaks(json.box),
                                json.description,
                            );
                        }
                        next();
                    });
                }
                next();
            }

            /**
             * Fetches a field's JSON data via AJAX and passes it to callback(json).
             * callback is always invoked exactly once, with null on failure, so
             * callers (e.g. printFields' queue) can rely on it to advance.
             */
            function getFieldObject(id, extension, standard, callback) {
                var input = {};
                input.id = id;
                input.extension = extension;
                if (typeof standard !== "undefined") {
                    input.standard = encodeURIComponent(standard.replace(/#/g, ""));
                }

                $.ajax({
                    type: "POST",
                    url: "index.php?option=com_secretary&task=ajax.getField",
                    dataType: "json",
                    data: input,
                })
                    .done(function (data) {
                        callback(data);
                    })
                    .fail(function () {
                        callback(null);
                    });
            }

            // First output
            printFields(fields);

            $(document).on("click", ".field-remove", function () {
                $(this).parents(".field-item").remove();
                return false;
            });
        };

        Secretary.Ajax = {
            call: function (container, task, id) {
                $(container).addClass("ui-autocomplete-loading");
                var url =
                    "index.php?option=com_secretary&task=" +
                    task +
                    "&id=" +
                    id +
                    "&" +
                    Joomla.getOptions("csrf.token") +
                    "=1";
                $.getJSON(url, function (data) {
                    $(container).removeClass("ui-autocomplete-loading");
                    $(container).replaceWith(
                        '<div class="secretary-btn secretary-btn-email-disable">' + data.msg + "</div>",
                    );
                });
            },
        };

        Secretary.submitbutton = function (task) {
            document.adminForm.task.value = task;
            document.adminForm.submit();
        };

        //-----------------	S e a r c h ----------------------------------------------

        //--- Assign methods ----------------------------------------------------

        Secretary.Search = {
            drawBlockInput: function (container, title) {
                $(container).parent().children("div.input-blocked").remove();
                $(container)
                    .parent()
                    .prepend($('<div class="input-blocked">').text(title).append(Secretary.Search.removeInput));
                $(container).hide();
            },

            drawBudgetContainer: function (item, container) {
                if (typeof item.id == "undefined") return;

                var container = container || "input.search-documents";
                Secretary.Search.drawBlockInput(container, item.value);
                $("#jform_document_id").val(item.id);

                // A document picked in the dialog comes without currency and date
                var filled = function (values, glue) {
                    return $.grep(values, Boolean).join(glue);
                };
                var link = $('<a target="_blank">')
                    .attr(
                        "href",
                        "index.php?option=com_secretary&view=document&id=" +
                            Number(item.id) +
                            "&tmpl=component&layout=preview",
                    )
                    .text(filled([item.category, item.created], " / "));

                $(".budget")
                    .empty()
                    .append($('<div class="budget-total">').text(filled([item.total, item.currency], " ")))
                    .append($('<div class="budget-category">').append(link));
            },

            extractLast: function (term) {
                split = function (val) {
                    return val.split(/;\s*/);
                };
                return split(term).pop();
            },

            removeInput: '<span class="removeInput">x</span>',
        };

        /**
         * Search for Documents
         */
        $(document).on("focus", "input.search-documents", function () {
            $(this)
                .autocomplete({
                    source: "index.php?option=com_secretary&task=ajax.search&section=documents",
                    minLength: 1,
                    open: function (event, ui) {
                        $(".ui-autocomplete").css("z-index", 1000);
                    },
                    select: function (event, ui) {
                        var parent = $(this).parent();
                        if (parent.hasClass("secretary-field-control")) {
                            Secretary.Search.drawBudgetContainer(ui.item, this);
                        } else if (parent.hasClass("table-item-col-2")) {
                            var row = parent.parent();
                            row.find(".table-item-nr").val(ui.item.nr);
                            row.find(".table-item-created").val(ui.item.created);
                            row.find(".table-item-deadline").val(ui.item.deadline);
                            row.find(".table-item-price").html(Number(ui.item.subtotal));
                            row.find(".table-item-taxrate").html(Number(ui.item.tax));
                            row.find(".table-item-col-5 span").html(Number(ui.item.total));
                            row.find("input.table-item-total").val(Number(ui.item.total));

                            row.find(".add-subject-as-contact span").text(ui.item.subject.fullname || "");
                            row.find("input.table-item-subjectid").val(Number(ui.item.subjectid));
                            Secretary.Document.calculate.total();
                            $(this).next().val(ui.item.id);
                            chosenSubject = ui.item.subject;
                        }
                    },
                })
                .autocomplete("instance")._renderItem = function (ul, item) {
                return Secretary.Helpers.suggestion(ul, item.value, [
                    item.subject.fullname || "",
                    item.total + " " + item.currency,
                ]);
            };
        });

        if (typeof budget !== "undefined") {
            Secretary.Search.drawBudgetContainer(budget, "input.search-documents");
        }

        if ($(".search-locations").length) {
            var ext = $("input.search-locations").data("extension");
            $("input.search-locations")
                .autocomplete({
                    source: "index.php?option=com_secretary&task=ajax.search&section=locations&extension=" + ext,
                    minLength: 2,
                    open: function (event, ui) {
                        $(".ui-autocomplete").css("z-index", 1000);
                    },
                    select: function (event, ui) {
                        Secretary.Search.drawBlockInput(this, ui.item.title);
                        $("#jform_location_id").val(ui.item.id);
                    },
                })
                .autocomplete("instance")._renderItem = function (ul, item) {
                return Secretary.Helpers.suggestion(ul, item.title, [Secretary.Helpers.address(item)]);
            };
        }

        /**
         * Search for contact locations
         */
        $(document).on("focus", "input.search-subject-zip, input.search-subject-location", function () {
            var type = this.id == "jform_subject_zip" ? "zip" : "location";
            $(this)
                .autocomplete({
                    source: "index.php?option=com_secretary&task=ajax.searchSubjectLocation&type=" + type,
                    minLength: 2,
                    open: function (event, ui) {
                        $(".ui-autocomplete").css("z-index", 1000);
                    },
                    select: function (event, ui) {
                        $("#jform_subject_zip").val(ui.item.zip);
                        $("#jform_subject_location").val(ui.item.location);
                    },
                })
                .autocomplete("instance")._renderItem = function (ul, item) {
                return Secretary.Helpers.suggestion(ul, item.zip + " " + item.location);
            };
        });

        if ($(".search-features").length) {
            var theList = ".posts.multiple-input-selection";
            var source = $(theList).data("source");
            var extension = $(theList).data("extension");
            var counter = $(theList).data("counter");

            /**
             * Connections Object
             */
            Secretary.Features = {
                clear: function () {
                    $(theList).focusout(function () {
                        $(".search-features").val("");
                    });
                },
                input: function (name, type, key, counter) {
                    return (
                        '<input type="' +
                        type +
                        '" name="jform[features][' +
                        counter +
                        "][" +
                        name +
                        ']" value="' +
                        Secretary.Helpers.htmlEntities(key) +
                        '">'
                    );
                },
                textarea: function (name, key, counter) {
                    return (
                        '<textarea name="jform[features][' +
                        counter +
                        "][" +
                        name +
                        ']" class="secretary-input" placeholder="...">' +
                        Secretary.Helpers.htmlEntities(key) +
                        "</textarea>"
                    );
                },
                results: function () {
                    var counter = 0;
                    for (var key in featuresList) {
                        if (featuresList.hasOwnProperty(key)) {
                            var subject = featuresList[key];
                            var li =
                                '<div class="added-post">' +
                                '<div class="added-post-left">' +
                                '<div class="added-post-title">' +
                                Secretary.Helpers.htmlEntities(subject.firstname + " " + subject.lastname) +
                                Secretary.Features.input("id", "hidden", subject.id, counter) +
                                "</div>";
                            delete subject.id;
                            delete subject.firstname;
                            delete subject.lastname;
                            li += Secretary.Features.textarea("note", subject.note, counter);
                            delete subject.note;

                            for (var attributes in subject) {
                                li += Secretary.Features.input(attributes, "hidden", subject[attributes], counter);
                            }

                            li += "</div>" + Secretary.Search.removeInput + "</div>";

                            $(li).prependTo("div.posts");
                            counter++;
                        }
                    }
                },
            };

            /**
             * Autocomplete Contacts search
             */
            $(".search-features")
                .autocomplete({
                    source: function (request, response) {
                        $.getJSON(
                            "index.php?option=com_secretary&task=ajax.search&section=subjects&source=" + source,
                            {
                                term: Secretary.Search.extractLast(request.term),
                            },
                            response,
                        );
                    },
                    focus: function () {
                        return false;
                    },
                    search: function () {
                        var term = Secretary.Search.extractLast(this.value);
                        if (term.length < 2) {
                            return false;
                        }
                    },
                    select: function (event, ui) {
                        var li =
                            '<div class="added-post">' +
                            '<div class="added-post-left">' +
                            '<div class="added-post-title">' +
                            Secretary.Helpers.htmlEntities(ui.item.value) +
                            Secretary.Features.input("id", "hidden", ui.item.id, counter) +
                            "</div>" +
                            Secretary.Features.textarea("note", "", counter) +
                            "</div>" +
                            Secretary.Search.removeInput +
                            "</div>";
                        $(li).prependTo("div.posts");
                        $(this).val("");
                        counter++;
                        return false;
                    },
                })
                .autocomplete("instance")._renderItem = function (ul, item) {
                return Secretary.Helpers.suggestion(ul, item.value, [Secretary.Helpers.address(item)]);
            };

            Secretary.Features.clear();

            if (typeof featuresList !== "undefined") {
                Secretary.Features.results();
            }
        }

        $(document).on("click", ".removeInput", function () {
            var container = $(this).parent();
            var control = container.parent();
            container.remove();
            if (!control.find("input.search-block-input").is(":visible")) {
                control.find("input.search-block-input").show();
                control.find("div.budget").empty();
                control.children("input").val("");
            }
        });

        $(document).on("click", ".secretary-btn-submittask", function () {
            var confirmText = $(this).data("confirm");
            if (confirmText && !window.confirm(confirmText)) {
                return;
            }
            var form = $(this).parents("form:first");
            var dialog = $(this).closest("joomla-dialog");
            if (!form.length) {
                // relocateToDialogFooter() (see bottom of this file) moves
                // .secretary-modal-bottom buttons into the parent document's
                // dialog footer for iframe popups, severing them from the
                // <form> that stays inside the iframe. Reach back in for it.
                var iframe = dialog.find("iframe.iframe-content")[0];
                if (iframe && iframe.contentDocument) {
                    form = $(iframe.contentDocument).find("form:first");
                    // The popup reloads itself with the result; the page
                    // behind it shows the change once the popup is closed.
                    if (!dialog[0].dataset.secretaryReloadOnClose) {
                        dialog[0].dataset.secretaryReloadOnClose = "1";
                        dialog[0].addEventListener("joomla-dialog:close", function () {
                            window.location.replace(window.location.href.split("#")[0]);
                        });
                    }
                }
            }
            // One submission per click, however long the task takes
            $(this).siblings(".secretary-btn-submittask").addBack().prop("disabled", true);
            var formTask = form.children("#form-task");
            var value = $(this).data("value");
            formTask.val(value);
            form.submit();
        });

        //--------	Sidebar ----------------------------------------

        $(".secretary-toggle-sidebar").click(function () {
            $(".secretary-container").toggleClass("active");
        });

        $("#show-sidebar").hide();

        $(document).on("change", "#document-repetition-check", function () {
            $(this).next(".repetition-container").slideToggle().toggleClass("out");
        });

        $(".secretary-accordion-toggle").click(function () {
            var target = $(this).data("target");
            $(target).slideToggle().toggleClass("out");
            $(this).toggleClass("fa-angle-left fa-angle-down");
        });

        $("#sidebar-angle").click(function () {
            $(this).toggleClass("show-sidebar hide-sidebar");
            $(".nav-item-text").toggleClass("hide-sidebar-text");

            var children = $(this).children();
            if (children.hasClass(".fa-angle-left")) children.toggleClass("fa-angle-left fa-angle-right");
            else children.toggleClass("fa-angle-right fa-angle-left");

            var angle = $(".secretary-sidebar-container").find(".secretary-accordion-toggle");
            if (angle.hasClass(".fa-angle-down")) angle.toggleClass("fa-angle-down fa-angle-right");
            else angle.toggleClass("fa-angle-left fa-angle-right");

            var down = children.hasClass("fa-angle-right");
            $(".secretary-sidebar-container").toggleClass("hidden-sidebar");
            $.ajax({
                url: "index.php?option=com_secretary&task=ajax.toggleSidebar&v=" + +down,
            });
        });

        // The buttons for a list's selected rows show while a row is selected.
        // Joomla counts the selected rows in the form's boxchecked and announces
        // each change of it; other checkboxes of the page, such as the column
        // picker's, select no row. Listened to on the document, as some lists
        // are loaded later.
        document.addEventListener("change", function (event) {
            if (event.target.name !== "boxchecked") {
                return;
            }
            var buttons = $(".secretary-container button.hidden-toolbar-btn").stop(true, true);
            if (parseInt(event.target.value, 10) > 0) {
                buttons.fadeIn();
            } else {
                buttons.fadeOut();
            }
        });

        //-----------------------------------------------------------------------

        //------------- Configuration - Access ----------------------------------

        $("#settings_access .acl-setting").change(function () {
            console.clear();
            var selectBox = $(this);
            var input = {};
            input.section = $(this).data("section");
            input.action = $(this).data("action");
            input.group = $(this).data("group");
            input.value = $(this).val();
            input[Joomla.getOptions("csrf.token")] = 1;
            var loader =
                "background: url(../media/system/images/modal/spinner.gif);display:inline-block;width:16px;height:16px;";
            selectBox.next().attr("style", loader);
            selectBox.next().removeClass("fa fa-check");
            $.ajax({
                type: "POST",
                url: "index.php?option=com_secretary&task=ajax.updatePermission",
                dataType: "json",
                data: input,
            }).done(function () {
                selectBox.next().removeAttr("style");
                selectBox.next().addClass("fa fa-check");
            });
        });

        $("select#jform_catid").change(function () {
            var v = $(this).val();
            $("input#catid").val(v);

            // An edit form's title: the singular of the category (layout.categoryTitle)
            var title = $(".secretary-category-title");
            if (title.length) {
                var singulars = title.data("singulars") || {};
                title.text(singulars[v] || title.data("default"));
            }
        });

        $(".custom-columns-btn").click(function () {
            $(this).toggleClass("active");
            $(this).attr("aria-expanded", $(this).hasClass("active") ? "true" : "false");
            $("#" + $(this).attr("aria-controls")).slideToggle();
        });

        // Delegated: the answer replaces the button, which is clicked again.
        // While it loads, the button keeps its content and so its size, and
        // shows a spinner in place of its label (see secretary.css).
        $(document).on("click", ".secretary-status-button", function () {
            var element = $(this);

            if (element.data("busy")) {
                return;
            }

            var section = element.data("section");
            var idle = function () {
                element.data("busy", false).removeClass("is-busy").removeAttr("aria-busy");
            };
            element.data("busy", true).addClass("is-busy").attr("aria-busy", "true");
            var data = { section: section, id: element.data("id") };
            data[Joomla.getOptions("csrf.token")] = 1;
            $.ajax({
                type: "POST",
                url: "index.php?option=com_secretary&task=ajax.setStates",
                data: data,
            })
                .done(function (response) {
                    // Nothing comes back for an item the user may not change
                    if ($.trim(response) === "") {
                        idle();

                        return;
                    }
                    element.replaceWith(response);

                    if (section === "documents") {
                        refreshDocumentsSummary();
                    }
                })
                .fail(idle);
        });

        // The documents list's sums by status, for the filters of the page
        function refreshDocumentsSummary() {
            var summary = $(".documents-sidebar-stats-status[data-summary-url]");

            if (!summary.length) {
                return;
            }
            var data = {};
            data[Joomla.getOptions("csrf.token")] = 1;
            $.ajax({
                type: "POST",
                url: summary.data("summary-url"),
                data: data,
            }).done(function (html) {
                summary.html(html);
            });
        }

        // A status of the documents' statistics filters the list by it, the
        // status already filtered by shows every status again. Delegated: the
        // sums are replaced after a status button (see above).
        $(document).on("click", ".documents-summary-filter", function () {
            var form = this.form;
            var select = $(form.elements.filter_published);
            var state = $(this).attr("aria-pressed") === "true" ? "" : String($(this).data("state"));

            // A status missing from the select (deleted, or of another list)
            // still filters: the form sends only a value the select offers
            var known = select.find("option").filter(function () {
                return this.value === state;
            });

            if (!known.length) {
                select.append(new Option(state, state));
            }
            select.val(state);
            form.submit();
        });

        $(".secretary-sort .move-up").click(function () {
            var parent = $(this).closest(".secretary-row-inner").parent();
            if (parent.hasClass("secretary-sort-row")) {
                var before = parent.prev();
                parent.insertBefore(before);
            }
        });

        $(".secretary-sort .move-down").click(function () {
            var parent = $(this).closest(".secretary-row-inner").parent();
            if (parent.hasClass("secretary-sort-row")) {
                var next = parent.next();
                parent.insertAfter(next);
            }
        });

        /**
         * Configuration View
         * Toggle PDF and show info
         */
        $("#pdf_select").change(function () {
            var value = $(this).val();
            $(".secretary-desc").children().hide();
            switch (value) {
                case "mpdf":
                    $(".secretary-desc #mpdf").show();
                    break;
                case "dompdf":
                    $(".secretary-desc #dompdf").show();
                    break;
            }
        });
    }
})(jQuery, Secretary);

// Neither inline nor iframe joomla-dialog content ends up in the dialog's own
// .joomla-dialog-header/.joomla-dialog-footer on its own (inline content is
// appended wholesale into .joomla-dialog-body; iframe content is a fully
// separate page, see secretary.php), so the .secretary-modal-top headline and
// .secretary-modal-bottom buttons render inside the scrollable body/page
// instead. Relocate them into the real header/footer once those exist, for a
// consistent look across both dialog types.
function relocateToDialogFooter(modalBottom, dialogFooter) {
    if (!modalBottom || !dialogFooter) {
        return;
    }
    // The dialog (and its footer) survives iframe navigations - e.g. the
    // repetition popup's own form submitting and redirecting back into
    // itself - so a stale relocation from the previous load has to be
    // cleared out first, or buttons pile up on every reload.
    dialogFooter.innerHTML = "";
    while (modalBottom.firstChild) {
        dialogFooter.appendChild(modalBottom.firstChild);
    }
    modalBottom.remove();
    dialogFooter.classList.remove("empty");
    dialogFooter.dataset.secretaryRelocated = "1";
}

// An iframe popup's new page without buttons of its own (nothing left to act
// on, say) must not keep the ones the previous page relocated.
function clearRelocatedFooter(dialogFooter) {
    if (!dialogFooter || !dialogFooter.dataset.secretaryRelocated) {
        return;
    }
    dialogFooter.innerHTML = "";
    dialogFooter.classList.add("empty");
    delete dialogFooter.dataset.secretaryRelocated;
}

// The headline moves into the header, and buttons marked
// data-dialog-header-button go left of its close button; a redundant custom
// close button (used by the inline batch dialogs) is dropped since the native
// joomla-dialog close button already covers that.
function relocateToDialogHeader(modalTop, dialogHeader) {
    if (!dialogHeader) {
        return;
    }
    // A previous load's buttons acted on a page that is gone
    dialogHeader.querySelectorAll("[data-dialog-header-button]").forEach(function (el) {
        el.remove();
    });
    if (!modalTop) {
        return;
    }
    var holder = dialogHeader.querySelector(".buttons-holder");
    if (holder) {
        var close = holder.querySelector("[data-button-close]");
        modalTop.querySelectorAll("[data-dialog-header-button]").forEach(function (button) {
            holder.insertBefore(button, close);
        });
    }
    var headline = modalTop.querySelector("h1, h2, h3, h4");
    if (headline) {
        // Same reload issue as the footer: drop any headline relocated
        // there by a previous load before inserting the current one.
        dialogHeader.querySelectorAll("h1, h2, h3, h4").forEach(function (el) {
            el.remove();
        });
        dialogHeader.insertBefore(headline, dialogHeader.firstChild);
        dialogHeader.classList.remove("empty");
    }
    modalTop.remove();
}

// Buttons marked data-needs-selection act on the rows checked in their form
// (cid[]) and stay disabled while none is, a data-selection-hint saying why.
// The page sends them enabled: without this script the server says so.
// Called before relocation, which takes the buttons out of the form.
function bindSelectionButtons(modalBottom) {
    var form = modalBottom && modalBottom.closest("form");
    if (!form) {
        return;
    }
    var buttons = Array.prototype.slice.call(modalBottom.querySelectorAll("[data-needs-selection]"));
    if (!buttons.length) {
        return;
    }
    var hint = modalBottom.querySelector("[data-selection-hint]");
    var update = function () {
        var none = !form.querySelector('input[name="cid[]"]:checked');
        buttons.forEach(function (button) {
            button.disabled = none;
        });
        if (hint) {
            hint.hidden = !none;
        }
    };
    form.addEventListener("change", update);
    update();
}

// Inline batch dialogs: the content lands in the same document as the dialog.
document.addEventListener("joomla:updated", function (event) {
    var target = event.target;
    if (!target || typeof target.closest !== "function") {
        return;
    }

    var dialog = target.closest("joomla-dialog");
    var dialogHeader = dialog && dialog.querySelector(".joomla-dialog-header");
    var dialogFooter = dialog && dialog.querySelector(".joomla-dialog-footer");
    var modalBottom = target.querySelector(".secretary-modal-bottom");
    bindSelectionButtons(modalBottom);
    relocateToDialogHeader(target.querySelector(".secretary-modal-top"), dialogHeader);
    relocateToDialogFooter(modalBottom, dialogFooter);
});

// Tabs: every link with role="tab" in a .secretary-tabs list shows the panel its
// address names and hides those of the list's other tabs. A list may hold other
// links, too, and a panel may hold tabs of its own.
Secretary.Tabs = {
    /** The tabs of the list a tab belongs to. */
    siblings: function (tab) {
        return Array.from(tab.closest(".secretary-tabs").querySelectorAll('[role="tab"]'));
    },

    panel: function (tab) {
        return document.getElementById(tab.getAttribute("href").slice(1));
    },

    /** Shows a tab's panel, or only tells assistive technology which one is shown. */
    show: function (tab) {
        Secretary.Tabs.siblings(tab).forEach(function (sibling) {
            var panel = Secretary.Tabs.panel(sibling);
            var isShown = sibling === tab;
            sibling.classList.toggle("active", isShown);
            sibling.setAttribute("aria-selected", isShown);
            // The tab key reaches the shown tab, the arrow keys the others
            sibling.tabIndex = isShown ? 0 : -1;
            if (panel) {
                panel.classList.toggle("active", isShown);
            }
        });
    },

    init: function (list) {
        var tabs = Array.from(list.querySelectorAll('[role="tab"]'));
        tabs.forEach(function (tab) {
            var panel = Secretary.Tabs.panel(tab);
            tab.parentElement.setAttribute("role", "presentation");
            if (panel) {
                tab.id = tab.id || panel.id + "-tab";
                tab.setAttribute("aria-controls", panel.id);
                panel.setAttribute("role", "tabpanel");
                panel.setAttribute("aria-labelledby", tab.id);
            }
        });
        if (tabs.length) {
            Secretary.Tabs.show(list.querySelector('[role="tab"].active') || tabs[0]);
        }
    },
};

jQuery(document).ready(function () {
    document.querySelectorAll(".secretary-tabs").forEach(Secretary.Tabs.init);
});

document.addEventListener("click", function (event) {
    var tab = event.target.closest('.secretary-tabs [role="tab"]');
    if (tab) {
        event.preventDefault();
        Secretary.Tabs.show(tab);
    }
});

document.addEventListener("keydown", function (event) {
    var tab = event.target.closest('.secretary-tabs [role="tab"]');
    if (!tab) {
        return;
    }
    var tabs = Secretary.Tabs.siblings(tab);
    var index = tabs.indexOf(tab);
    var target = {
        ArrowLeft: tabs[index - 1] || tabs[tabs.length - 1],
        ArrowRight: tabs[index + 1] || tabs[0],
        Home: tabs[0],
        End: tabs[tabs.length - 1],
    }[event.key];
    if (target) {
        event.preventDefault();
        Secretary.Tabs.show(target);
        target.focus();
    }
});

// A print button prints its own page. Bound here, in that page's window, it
// still prints the page alone once moved into the header of the dialog that
// shows the page in a frame.
jQuery(document).ready(function () {
    document.querySelectorAll("[data-secretary-print]").forEach(function (button) {
        button.addEventListener("click", function () {
            window.focus();
            window.print();
        });
    });
});

// Iframe dialogs (email/preview popups): this script also runs inside the
// iframe's own page, which has to reach across the (same-origin) frame
// boundary into the parent document to find the dialog's header/footer.
jQuery(document).ready(function () {
    if (window.parent === window || !window.frameElement) {
        return;
    }

    var dialog = window.frameElement.closest("joomla-dialog");
    var dialogHeader = dialog && dialog.querySelector(".joomla-dialog-header");
    var dialogFooter = dialog && dialog.querySelector(".joomla-dialog-footer");
    var modalBottom = document.querySelector(".secretary-modal-bottom");
    bindSelectionButtons(modalBottom);
    clearRelocatedFooter(dialogFooter);
    relocateToDialogHeader(document.querySelector(".secretary-modal-top"), dialogHeader);
    relocateToDialogFooter(modalBottom, dialogFooter);
});
