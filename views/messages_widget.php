<style>
    /* Separate the listing link from the eye/filter pair */
    #events-widget .panel-title > a.btn {
        margin-left: 10px;
    }
</style>

<div class="col-lg-8 col-md-6">

    <div class="panel panel-default" id="events-widget">

        <div class="panel-heading" data-container="body" data-i18n="[title]events.widget_title">

            <h3 class="panel-title"><i class="fa fa-bullhorn"></i>
                <span data-i18n="event_plural"></span>
                <button type="button" class="btn btn-default btn-xs pull-right" id="events-filter-all" data-toggle="tooltip" data-placement="top" data-i18n="[title]event.filter_show_all;[aria-label]event.filter_show_all" data-container="body">
                    <i class="fa fa-eye"></i>
                </button>
                <button type="button" class="btn btn-default btn-xs pull-right" id="events-filter-hide-100x" data-toggle="tooltip" data-placement="top" data-i18n="[title]event.filter_hide_100x;[aria-label]event.filter_hide_100x" data-container="body">
                    <i class="fa fa-filter"></i>
                </button>
                <list-link data-url="/show/listing/event/event"></list-link>
            </h3>

        </div>

        <div class="list-group scroll-box" style="max-height: 308px"></div>

    </div><!-- /panel -->

</div><!-- /col -->

<script src="<?php echo url('module/event/js/format_event_data')?>"></script>

<script>
var toBooleanPref = function(value) {
    return value === true || value === 'true' || value === 1 || value === '1';
};

var getEventPref = function() {
    var mrPref;
    if (typeof mr !== 'undefined' && typeof mr.getPref === 'function') {
        mrPref = mr.getPref('event_hide_100x');
        if (mrPref !== undefined && mrPref !== null) {
            return toBooleanPref(mrPref);
        }
    }

    return toBooleanPref(localStorage.getItem('event_hide_100x'));
};

var setEventPref = function(value) {
    localStorage.setItem('event_hide_100x', value ? 'true' : 'false');

    if (typeof mr !== 'undefined' && typeof mr.setPref === 'function') {
        mr.setPref('event_hide_100x', value);
    }
};

var eventHide100x = getEventPref();
var eventWidgetRequest = null;
var eventWidgetUpdateSeq = 0;

var parseEventData = function(item) {
    if (! item.data) {
        return {};
    }

    try {
        return JSON.parse(item.data);
    } catch (e) {
        console.log("Error parsing event data:", e);
        return {};
    }
};

var isIgnoredApplicationsMessage = function(parsedData) {
    return parsedData.error &&
        typeof parsedData.error === 'string' &&
        parsedData.error.indexOf("skipping SPApplicationsDataType query") !== -1;
};

var extractStringsDeep = function(value) {
    var values = [];

    if (typeof value === 'string') {
        values.push(value);
        return values;
    }
    if (typeof value === 'number') {
        values.push(String(value));
        return values;
    }
    if (! value || typeof value !== 'object') {
        return values;
    }

    if (Array.isArray(value)) {
        for (var i = 0; i < value.length; i++) {
            values = values.concat(extractStringsDeep(value[i]));
        }
        return values;
    }

    for (var key in value) {
        if (Object.prototype.hasOwnProperty.call(value, key)) {
            values = values.concat(extractStringsDeep(value[key]));
        }
    }

    return values;
};

var shouldHideFromStrings = function(messages) {
    if (! messages.length) {
        return false;
    }

    var has100x = false;
    var hasOtherErrorCode = false;
    var codeRegex = /(^|[^\d])\-100\d*\b/i;
    var anyErrorCodeRegex = /(^|[^\d])\-\d{3,5}\b/i;

    for (var i = 0; i < messages.length; i++) {
        var message = String(messages[i] || '');
        if (codeRegex.test(message)) {
            has100x = true;
            continue;
        }
        if (anyErrorCodeRegex.test(message)) {
            hasOtherErrorCode = true;
        }
    }

    // Hide if we found -100x and did not find any different error code.
    return has100x && ! hasOtherErrorCode;
};

var needsMunkireportLookup = function(item, parsedData) {
    var looksLikeMunkiEvent = item.module === 'munkireport' || /munki\./i.test(item.msg || '');

    return looksLikeMunkiEvent &&
        parsedData.count > 1;
};

var parseJsonMessages = function(payload) {
    if (! payload) {
        return [];
    }

    try {
        var parsed = typeof payload === 'string' ? JSON.parse(payload) : payload;
        if (Array.isArray(parsed)) {
            return extractStringsDeep(parsed);
        }
    } catch (e) {
        console.log('Error parsing munkireport payload:', e);
    }

    return [];
};

var getMunkireportMessages = function(item) {
    var fieldCandidates = [];
    if (item.msg === 'munki.warning' || item.type === 'warning') {
        fieldCandidates = ['munkireport_warning_json', 'munkireport_error_json'];
    } else if (item.msg === 'munki.error' || item.type === 'danger') {
        fieldCandidates = ['munkireport_error_json', 'munkireport_warning_json'];
    } else {
        fieldCandidates = ['munkireport_error_json', 'munkireport_warning_json'];
    }

    for (var i = 0; i < fieldCandidates.length; i++) {
        var messages = parseJsonMessages(item[fieldCandidates[i]]);
        if (messages.length) {
            return messages;
        }
    }

    return [];
};

var shouldHide100xEvent = function(item, parsedData) {
    var directStrings = extractStringsDeep(parsedData);

    // For grouped Munki rows like "2 Munki Errors", inspect joined error_json/warning_json.
    if (needsMunkireportLookup(item, parsedData)) {
        var underlyingMessages = getMunkireportMessages(item);
        if (underlyingMessages.length) {
            return shouldHideFromStrings(underlyingMessages);
        }
    }

    return shouldHideFromStrings(directStrings);
};

var updateEventFilterButtons = function() {
    $('#events-filter-all').toggleClass('active', ! eventHide100x);
    $('#events-filter-hide-100x').toggleClass('active', eventHide100x);
};

$('#events-widget .panel-title [data-toggle="tooltip"]').tooltip({
    placement: 'top',
    container: 'body'
});

$('#events-filter-all').off('click.eventWidget').on('click.eventWidget', function() {
    eventHide100x = false;
    setEventPref(false);
    updateEventFilterButtons();
    $(document).trigger('appUpdate');
});

$('#events-filter-hide-100x').off('click.eventWidget').on('click.eventWidget', function() {
    eventHide100x = true;
    setEventPref(true);
    updateEventFilterButtons();
    $(document).trigger('appUpdate');
});

$(document).off('appUpdate.eventWidget').on('appUpdate.eventWidget', function() {

    eventWidgetUpdateSeq++;
    var currentUpdateSeq = eventWidgetUpdateSeq;
    var isStaleUpdate = function() {
        return currentUpdateSeq !== eventWidgetUpdateSeq;
    };

    var list = $('#events-widget div.scroll-box'),
        get_module_item = function(item) {
            formatEventData(item);

            // Whitelist type → icon (do not interpolate untrusted item.type into HTML)
            var icon;
            if (item.type == "danger") {
                icon = '<i class="text-danger fa fa-times-circle"></i> ';
            } else if (item.type == "warning") {
                icon = '<i class="text-warning fa fa-warning"></i> ';
            } else if (item.type == "success") {
                icon = '<i class="text-success fa fa-check-circle"></i> ';
            } else {
                icon = '<i class="text-info fa fa-info-circle"></i> ';
            }

            var url = appUrl + '/clients/detail/' + item.serial_number + item.tab,
                date = moment(item.timestamp * 1000);
            
            // Label + pull-right flex row (see .scroll-box in style.css) keeps
            // "from now" clear of the scrollbar; wrap class allows multi-line msgs.
            // Bootstrap tip on relative time shows exact local time.
            return $('<a class="list-group-item">')
                        .attr('href', url)
                        .append($('<span class="mr-scrollbox-label mr-scrollbox-wrap">')
                            .append(icon)
                            .append($('<span>').text(item.computer_name))
                            .append($('<span class="hidden-xs"> | </span>'))
                            .append($('<br class="visible-xs-inline">'))
                            .append($('<span>').text(item.module + ' ' + item.msg)))
                        .append($('<span class="pull-right">')
                            .attr('data-toggle', 'tooltip')
                            .attr('data-placement', 'top')
                            .attr('data-container', 'body')
                            .attr('title', date.format('llll'))
                            .text(date.fromNow()));
        };

    var destroyEventTimeTips = function() {
        list.find('[data-toggle="tooltip"]').each(function() {
            var $el = $(this);
            if ($el.data('bs.tooltip')) {
                $el.tooltip('destroy');
            }
        });
        $('body > .tooltip').remove();
    };

    var initEventTimeTips = function() {
        list.find('[data-toggle="tooltip"]').tooltip({
            placement: 'top',
            container: 'body',
            trigger: 'hover'
        });
    };

    if (eventWidgetRequest && eventWidgetRequest.readyState !== 4) {
        eventWidgetRequest.abort();
    }

    eventWidgetRequest = $.getJSON(appUrl + '/module/event/get/80') // TODO make this configurable
    .done(function(data) {
        if (isStaleUpdate()) {
            return;
        }

        if (data.error) {
            alert(data.error);
            if (data.reload) {
                location.reload();
            }
        }
        destroyEventTimeTips();
        list.empty();

        var items = data.items || [];
        var nodes = [];

        for (var i = 0; i < items.length; i++) {
            var item = items[i];
            var parsedData = parseEventData(item);
            if (isIgnoredApplicationsMessage(parsedData)) {
                continue;
            }
            if (eventHide100x && shouldHide100xEvent(item, parsedData)) {
                continue;
            }

            nodes.push(get_module_item(item));
        }

        if (nodes.length) {
            list.append(nodes);
            initEventTimeTips();
        } else {
            list.append('<span class="list-group-item">No messages</span>');
        }

        updateEventFilterButtons();
    }).fail(function(jqxhr, textStatus, error) {
        if (isStaleUpdate() || textStatus === 'abort') {
            return;
        }

        destroyEventTimeTips();
        list.empty();
        var err = textStatus + ", " + error;
        list.append('<span class="list-group-item list-group-item-danger">'+
            "Request Failed: " + err + '</span>');
    }).always(function() {
        if (! isStaleUpdate()) {
            eventWidgetRequest = null;
        }
    });
});
</script>
