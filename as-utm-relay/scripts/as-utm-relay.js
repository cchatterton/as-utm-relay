(function () {
  window.ASUR_UTM_RELAY = window.ASUR_UTM_RELAY || { version: 1, updated_at: "", touches: [] };

  document.dispatchEvent(
    new CustomEvent("asur:ready", {
      detail: window.ASUR_UTM_RELAY,
    })
  );
})();
