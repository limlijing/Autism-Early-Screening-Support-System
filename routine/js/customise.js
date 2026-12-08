// customise.js - drag and drop to change the order of the activities
// (uses the SortableJS library that is loaded in customise.php)

var sortList = document.getElementById("sortList");
var orderInput = document.getElementById("orderInput");

// Put the ids of the activities in the hidden box, for example "3,1,2"
function updateOrder() {
    var ids = [];
    var items = sortList.getElementsByTagName("li");

    for (var i = 0; i < items.length; i++) {
        ids.push(items[i].getAttribute("data-id"));
    }
    orderInput.value = ids.join(",");
}

Sortable.create(sortList, {
    handle: ".handle",
    animation: 150,
    onEnd: updateOrder
});

updateOrder();
