<template>
    <div class="p-2">

        <!-- EMPTY CART -->
        <div v-if="cart.length === 0" class="text-center py-5 text-muted">
            🛒 <br />
            <span>No items in your cart.</span>
        </div>

        <!-- CART LIST -->
        <a-list v-else :data-source="cart" item-layout="horizontal">

            <template #renderItem="{ item, index }">
                <a-list-item>
                    <a-space align="center" class="w-100 justify-between">

                        <!-- Checkbox -->
                        <a-checkbox v-model:checked="selected[index]" />

                        <!-- Image + Info -->
                        <a-list-item-meta class="flex-grow">
                            <template #avatar>
                                <img :src="item.image"
                                    style="width:60px;height:60px;border-radius:6px;object-fit:cover;" />
                            </template>

                            <template #title>
                                {{ item.product_name }}
                            </template>

                            <template #description>
                                Variant: <b>{{ item.variant_name }}</b>
                                &ensp; | &ensp; Qty: {{ item.quantity }}
                            </template>
                        </a-list-item-meta>

                        <!-- Price -->
                        <div class="text-end" style="min-width: 80px;">
                            <b>${{ item.price }}</b>
                        </div>

                        <!-- Remove Single -->
                        <a-button danger type="text" @click="removeItem(index)">✖</a-button>

                    </a-space>
                </a-list-item>
            </template>

        </a-list>

        <!-- SUMMARY -->
        <div v-if="cart.length > 0" class="mt-3 p-2 border-top">

            <a-space direction="vertical" class="w-100">

                <!-- Selected Total -->
                <div class=" p-2 rounded border text-end">
                    Selected Items: <b>{{ selectedTotalQty }}</b><br />
                    Selected Total: <b>${{ selectedTotalPrice }}</b>
                </div>

                <!-- Notes -->
                <a-textarea v-model:value="notes" rows="3" placeholder="Add order notes… (optional)"
                    style="border-radius: 8px;" />




                <!-- Address -->
                <a-input v-model:value="address" placeholder="Enter your address…" style="border-radius: 8px;" />

                <!-- Delivery Method -->
                <a-radio-group v-model:value="deliveryMethod" class="mt-2">
                    <a-radio value="pickup">🏬 ទៅយកផ្ទាល់</a-radio>
                    <a-radio value="delivery">🚚 ដឹកជញ្ជូន</a-radio>
                </a-radio-group>

                <!-- Delivery Company (if delivery) -->
                <div v-if="deliveryMethod === 'delivery'" class="mt-2">
                    <a-select v-model:value="deliveryCompany" placeholder="Select Delivery Company"
                        style="width: 100%;">
                        <a-select-option value="J&T">J&T Express</a-select-option>
                        <a-select-option value="ZTO">ZTO Express</a-select-option>
                        <a-select-option value="Cambodia Post">Cambodia Post</a-select-option>
                        <a-select-option value="PPL">PPL Express</a-select-option>
                        <a-select-option value="Kerry">Kerry Express</a-select-option>
                    </a-select>
                </div>


                <!-- ACTION BUTTONS -->
                <a-button danger block @click="clearSelected">
                    Remove Selected
                </a-button>

                <a-button danger block @click="clearAll">
                    Clear All
                </a-button>

                <a-button type="primary" block @click="copyToClipboard">
                    Copy Order (Selected)
                </a-button>

                <a-button block @click="shareWhatsApp">
                    Share via WhatsApp
                </a-button>

                <a-button block @click="shareTelegram">
                    Share via Telegram
                </a-button>

            </a-space>

        </div>
    </div>
</template>

<script setup>
    import { ref, computed } from "vue"
    import { message } from "ant-design-vue"

    /* ------------------------------------------------------------------
        CART STORAGE
    ------------------------------------------------------------------ */
    const cart = ref(JSON.parse(localStorage.getItem("cart") || "[]"))
    const selected = ref(cart.value.map(() => true)) // All checked by default
    const notes = ref("")

    const saveCart = () =>
        localStorage.setItem("cart", JSON.stringify(cart.value))

    /* ------------------------------------------------------------------
        REMOVE ITEM
    ------------------------------------------------------------------ */
    const removeItem = (index) => {
        cart.value.splice(index, 1)
        selected.value.splice(index, 1)
        saveCart()
        message.success("Item removed")
    }

    /* ------------------------------------------------------------------
        CLEAR SELECTED
    ------------------------------------------------------------------ */
    const clearSelected = () => {
        cart.value = cart.value.filter((_, i) => !selected.value[i])
        selected.value = selected.value.filter((_, i) => !selected.value[i])
        saveCart()
        message.success("Selected items removed")
    }

    /* ------------------------------------------------------------------
        CLEAR ALL
    ------------------------------------------------------------------ */
    const clearAll = () => {
        cart.value = []
        selected.value = []
        saveCart()
        message.success("Cart cleared")
    }

    /* ------------------------------------------------------------------
        TOTALS FOR SELECTED ONLY
    ------------------------------------------------------------------ */
    const selectedItems = computed(() =>
        cart.value.filter((_, i) => selected.value[i])
    )

    const selectedTotalQty = computed(() =>
        selectedItems.value.reduce((t, i) => t + i.quantity, 0)
    )

    const selectedTotalPrice = computed(() =>
        selectedItems.value.reduce((t, i) => t + i.price * i.quantity, 0).toFixed(2)
    )

    /* ------------------------------------------------------------------
        SHARE TEXT
    ------------------------------------------------------------------ */
    const address = ref("");
    const deliveryMethod = ref("");   // 'pickup' | 'delivery'
    const deliveryCompany = ref("");  // J&T, Cambodia Post, ZTO...

    const shareText = computed(() => {
        let text = `🛍️ *Order Summary*\n`;
        text += `------------------------------------\n`;

        selectedItems.value.forEach((i, index) => {
            text += `${index + 1}. 📦 *${i.product_name}*\n`;
            text += `   └ Variant: ${i.variant_name}\n`;
            text += `   └ Qty: ${i.quantity}\n`;
            text += `   └ Price: $${i.price * i.quantity}\n`;
            text += `------------------------------------\n`;
        });

        text += `🧮 *Total Items:* ${selectedTotalQty.value}\n`;
        text += `💰 *Grand Total:* $${selectedTotalPrice.value}\n`;

        text += `------------------------------------\n`;

        if (address.value.trim()) {
            text += `📍 *Customer Address:* ${address.value}\n`;
        }

        if (deliveryMethod.value === "pickup") {
            text += `🚶 *Receiving Method:* Pick-up at your location\n`;
        } else if (deliveryMethod.value === "delivery") {
            text += `🚚 *Delivery Method:* Shipping\n`;
            if (deliveryCompany.value) {
                text += `🏢 Delivery Company: ${deliveryCompany.value}\n`;
            }
        }

        if (notes.value.trim()) {
            text += `------------------------------------\n`;
            text += `📝 *Notes:*\n${notes.value}\n`;
        }

        text += `------------------------------------\n`;
        text += `🙏 Please confirm my order.`;

        return text;
    });




    const copyToClipboard = () => {
        navigator.clipboard.writeText(shareText.value)
        message.success("Copied!")
    }

    const shareWhatsApp = () =>
        window.open(`https://wa.me/?text=${encodeURIComponent(shareText.value)}`)

    const shareTelegram = () =>
        window.open(`https://t.me/share/url?text=${encodeURIComponent(shareText.value)}`)
</script>


