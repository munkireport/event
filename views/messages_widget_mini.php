<div class="col-lg-4 col-md-4">

    <div class="panel panel-default" id="events-widget">

        <div class="panel-heading" data-container="body" data-i18n="[title]events.widget_title">

            <h3 class="panel-title"><i class="fa fa-bullhorn"></i>
                <span data-i18n="event_plural"></span>
                <list-link data-url="/show/listing/event/event"></list-link>
            </h3>

        </div>

        <div class="list-group scroll-box" style="max-height: 308px"></div>

    </div><!-- /panel -->

</div><!-- /col -->

<script src="<?php echo url('module/event/js/format_event_data')?>"></script>

<script>
$(document).on('appUpdate', function() {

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

    $.getJSON(appUrl + '/module/event/get/80') // TODO make this configurable
    .done(function(data) {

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

            // Parse the data field and skip noisy applications messages
            if (item.data) {
                try {
                    var parsedData = JSON.parse(item.data);
                    if (parsedData.error && typeof parsedData.error === 'string' && parsedData.error.indexOf("skipping SPApplicationsDataType query") !== -1) {
                        continue;
                    }
                } catch (e) {
                    console.log("Error parsing data field or missing error message:", e);
                }
            }

            nodes.push(get_module_item(item));
        }

        if (nodes.length) {
            list.append(nodes);
            initEventTimeTips();
        } else {
            list.append('<span class="list-group-item">No messages</span>');
        }

    }).fail(function(jqxhr, textStatus, error) {
        destroyEventTimeTips();
        list.empty();
        var err = textStatus + ", " + error;
        list.append('<span class="list-group-item list-group-item-danger">'+
            "Request Failed: " + err + '</span>');
    });
});
</script>


