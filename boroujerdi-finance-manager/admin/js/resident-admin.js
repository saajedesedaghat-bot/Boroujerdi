jQuery(document).ready(function($) {
    const blockSelect = $("#_bfm_block_id_filter");
    const unitSelect = $("#_bfm_unit_id");
    const unitsByBlock = bfmUnitData.unitsByBlock;
    const currentUnitId = unitSelect.val(); // واحد فعلی در حالت ویرایش

    function updateUnitFilter() {
        const selectedBlock = blockSelect.val();
        let shouldResetUnit = true;

        unitSelect.find("option").each(function() {
            if (this.value !== "") {
                $(this).hide();
            }
        });

        if (selectedBlock && unitsByBlock[selectedBlock]) {
            unitsByBlock[selectedBlock].forEach(unit => {
                const option = unitSelect.find('option[value="' + unit.id + '"]');
                option.show();
                if (unit.id == currentUnitId) { // اگر واحد فعلی در بلوک جدید است
                    shouldResetUnit = false;
                }
            });
        }
        
        // اگر واحد فعلی خارج از بلوک انتخاب شده است (و بلوکی انتخاب شده است)، واحد را ریست کن
        if (selectedBlock && currentUnitId && shouldResetUnit) {
            // unitSelect.val(""); // از ریست در حالت ویرایش جلوگیری می‌کنیم مگر اینکه واقعاً کاربر بخواهد
        }
        
        // اگر در حالت افزودن هستیم و بلوک تغییر کرده، واحد را ریست کن
        if (!currentUnitId && selectedBlock) {
             unitSelect.val("");
        }
        
        // مطمئن می‌شویم واحد فعلی در حالت ویرایش دیده می‌شود
        if (currentUnitId) {
             unitSelect.find('option[value="' + currentUnitId + '"]').show();
        }
    }

    blockSelect.on("change", function() {
        updateUnitFilter();
    });
    
    // اجرای اولیه
    updateUnitFilter();
});