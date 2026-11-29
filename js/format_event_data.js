var eventMessageCombined = function(colNumber, row){
    // assumes colNumber is module, colNumber + 1 is message and
    // colNumber + 2 is data
    item = {
      module: $('td:eq('+colNumber+')', row).text(),
      msg: $('td:eq('+(colNumber+1)+')', row).text(),
      data: $('td:eq('+(colNumber+2)+')', row).text()
    }
    formatEventData(item);
    $('td:eq('+(colNumber+1)+')', row).text(item.msg)
    $('td:eq('+(colNumber+2)+')', row).hide();
}

var eventTypeLabel = function(colNumber, row){
  var typeCell = $('td:eq('+colNumber+')', row);
  var eventType = $.trim(typeCell.text()).toLowerCase();
  var classMap = {
    danger: 'danger',
    error: 'danger',
    critical: 'danger',
    warning: 'warning',
    warn: 'warning',
    info: 'info',
    notice: 'info',
    success: 'success',
    ok: 'success'
  };
  var labelClass = classMap[eventType] || 'default';
  var labelText = $.trim(typeCell.text()) || i18n.t('unknown');

  typeCell
    .empty()
    .append($('<span class="label label-'+labelClass+'">').text(labelText));
}

// Parse event.data JSON safely — malformed JSON must not break listing formatters.
// Do not name this parseEventData: messages_widget.php defines parseEventData(item)
// and would overwrite this when both scripts load on the dashboard.
var safeParseEventJson = function(raw){
  try {
    return JSON.parse(raw || '{}');
  } catch (e) {
    return {};
  }
}

// Format event data
var formatEventData = function(item){
  
  item.tab = '#tab_summary';
  
  if(item.module == 'munkireport' || item.module == 'managedinstalls'){
    item.tab = '#tab_munki';
    item.module = '';
    item.msg = i18n.t(item.msg, safeParseEventJson(item.data));
  }
  else if(item.module == 'diskreport'){
    item.tab = '#tab_storage-tab';
    item.module = '';
    item.msg = i18n.t(item.msg, safeParseEventJson(item.data));
  }
  else if(item.module == 'reportdata'){
    item.msg = i18n.t(item.msg);
  }
  else if(item.module == 'certificate'){
    item.tab = '#tab_certificate-tab';
    item.module = '';
    var parsedData = safeParseEventJson(item.data);
    // Convert unix timestamp to relative time
    if (parsedData.timestamp) {
      parsedData.moment = moment(parsedData.timestamp * 1000).fromNow();
    }
    item.msg = i18n.t(item.msg, parsedData);
  }
}
