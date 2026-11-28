(() => {
    const $ = (s) => document.querySelector(s);
    const esc = (s) =>
        String(s ?? "").replace(/[&<>"']/g, (c) => ({
            "&": "&amp;",
            "<": "&lt;",
            ">": "&gt;",
            "\"": "&quot;",
            "'": "&#39;",
        }[c]));
    const money = (n) =>
        "à§³" + Number(n || 0).toLocaleString("en-BD", {
            maximumFractionDigits: 0,
        });

    let token = "";
    let data = null;

    async function req(action, body) {
        const options = body === undefined
            ? {}
            : {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-Token": token,
                },
                body: JSON.stringify(body),
            };
        const response = await fetch(
            "admin.php?action=" + encodeURIComponent(action),
            options
        );

        let result = {};
        try {
            result = await response.json();
        } catch (_) {
            throw Error("Server response error.");
        }

        if (!response.ok) throw Error(result.error || "Request failed.");
        return result;
    }

    function showError(message) {
        const box = $("#error");
        box.textContent = message || "";
        box.classList.toggle("d-none", !message);
    }

    function openTab(name) {
        document.querySelectorAll("[data-tab]").forEach((button) =>
            button.classList.toggle("on", button.dataset.tab === name)
        );
        document.querySelectorAll("[data-pane]").forEach((pane) =>
            pane.classList.toggle("on", pane.dataset.pane === name)
        );
    }

    function drawStats() {
        const s = data.stats;
        const cards = [
            ["Paid sales", money(s.sales), "bi-currency-exchange"],
            ["Sales today", money(s.today_sales), "bi-graph-up-arrow"],
            ["Orders today", s.today, "bi-receipt"],
            ["Needs attention", s.attention, "bi-exclamation-circle"],
            ["Low stock", s.lowstock, "bi-box-seam"],
            ["Active products", s.products, "bi-basket"],
        ];

        $("#cards").innerHTML = cards
            .map((c) =>
                '<article class="cardx"><span class="card-icon"><i class="bi ' +
                c[2] +
                '"></i></span><small>' +
                esc(c[0]) +
                "</small><strong>" +
                esc(c[1]) +
                "</strong></article>"
            )
            .join("");
        $("#attentionBadge").textContent = Number(s.attention) ? s.attention : "";
    }

    function drawOverview() {
        const trend = data.sales_trend || [];
        const peak = Math.max(1, ...trend.map((day) => Number(day.sales)));
        const weekTotal = trend.reduce(
            (sum, day) => sum + Number(day.sales || 0),
            0
        );

        $("#weekSales").textContent = money(weekTotal);
        $("#salesChart").innerHTML = trend
            .map((day) => {
                const value = Number(day.sales || 0);
                const height = Math.max(
                    value ? 7 : 2,
                    Math.round((value / peak) * 100)
                );

                return (
                    '<div class="chart-column"><span class="chart-value">' +
                    (value ? esc(money(value)) : "") +
                    '</span><div class="chart-track"><i style="height:' +
                    height +
                    '%"></i></div><small>' +
                    esc(day.label) +
                    "</small></div>"
                );
            })
            .join("");

        const low = data.products
            .filter((p) => Number(p.active) && Number(p.stock) <= 5)
            .sort((a, b) => Number(a.stock) - Number(b.stock))
            .slice(0, 6);

        $("#lowStock").innerHTML = low.length
            ? low
                .map((p) =>
                    '<button class="stock-row" data-stock-product="' +
                    p.id +
                    '"><span class="stock-emoji">' +
                    esc(p.emoji) +
                    '</span><span class="stock-name">' +
                    esc(p.name) +
                    "<small>" +
                    esc(p.category_name) +
                    '</small></span><b class="' +
                    (Number(p.stock) === 0 ? "bad" : "") +
                    '">' +
                    (Number(p.stock) === 0
                        ? "Out"
                        : esc(p.stock) + " left") +
                    "</b></button>"
                )
                .join("")
            : '<p class="empty-copy">All active products are stocked well.</p>';

        const recent = data.orders.slice(0, 6);
        $("#recentOrders").innerHTML = recent.length
            ? recent
                .map(
                    (o) =>
                        '<div class="recent-row"><span class="recent-mark"><i class="bi bi-bag-check"></i></span><span class="recent-copy"><b>' +
                        esc(o.customer_name) +
                        "</b><small>" +
                        esc(o.order_ref) +
                        " Â· " +
                        esc(o.status.replaceAll("_", " ")) +
                        "</small></span><strong>" +
                        esc(money(o.total)) +
                        "</strong></div>"
                )
                .join("")
            : '<p class="empty-copy">New orders will appear here.</p>';
    }

    function drawProducts() {
        const select = $("#productForm [name=category_id]");
        const old = select.value;

        select.innerHTML = data.categories
            .map(
                (c) =>
                    '<option value="' +
                    c.id +
                    '">' +
                    esc(c.name) +
                    (Number(c.active) ? "" : " (Archived)") +
                    "</option>"
            )
            .join("");
        if ([...select.options].some((option) => option.value === old)) {
            select.value = old;
        }

        const query = $("#productSearch").value.trim().toLowerCase();
        const status = $("#productStatus").value;
        const products = data.products.filter((p) => {
            const matches = (
                String(p.name) +
                " " +
                String(p.category_name) +
                " " +
                String(p.badge || "")
            )
                .toLowerCase()
                .includes(query);
            const active = Number(p.active) === 1;
            const stock = status !== "low" || (active && Number(p.stock) <= 5);

            return (
                matches &&
                stock &&
                (!status ||
                    status === "low" ||
                    (status === "active" && active) ||
                    (status === "archived" && !active))
            );
        });

        $("#productCount").textContent =
            products.length + " shown Â· " + data.products.length + " total";
        $("#products").innerHTML =
            '<table><thead><tr><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th>Actions</th></tr></thead><tbody>' +
            (products.length
                ? products
                    .map(
                        (p) =>
                            "<tr><td><span class=\"product-name\"><span class=\"product-emoji\">" +
                            esc(p.emoji) +
                            "</span><span>" +
                            esc(p.name) +
                            "<small>" +
                            esc(p.badge || "") +
                            "</small></span></span></td><td>" +
                            esc(p.category_name) +
                            "</td><td>" +
                            esc(money(p.price)) +
                            ' <small class="muted">/ ' +
                            esc(p.unit) +
                            "</small></td><td><span class=\"stock-pill " +
                            (Number(p.stock) === 0
                                ? "out"
                                : Number(p.stock) <= 5
                                    ? "low"
                                    : "") +
                            "\">" +
                            (Number(p.stock) === 0
                                ? "Out of stock"
                                : esc(p.stock) + " in stock") +
                            "</span></td><td><span class=\"status-pill " +
                            (Number(p.active) ? "good" : "quiet") +
                            "\">" +
                            (Number(p.active) ? "Active" : "Archived") +
                            "</span></td><td><div class=\"actions\"><button class=\"smallbtn\" data-edit=\"" +
                            p.id +
                            "\">Edit</button>" +
                            (Number(p.active)
                                ? '<button class="smallbtn bad" data-archive="' +
                                  p.id +
                                  '">Archive</button>'
                                : '<button class="smallbtn" data-restore="' +
                                  p.id +
                                  '">Restore</button>') +
                            "</div></td></tr>"
                    )
                    .join("")
                : '<tr><td colspan="6" class="empty-cell">No products match this view.</td></tr>') +
            "</tbody></table>";
    }

    function drawCategories() {
        $("#categories").innerHTML =
            '<table><thead><tr><th>Category</th><th>Products</th><th>Order</th><th>Status</th><th>Actions</th></tr></thead><tbody>' +
            data.categories
                .map((c) => {
                    const count = data.products.filter(
                        (p) =>
                            Number(p.category_id) === Number(c.id) &&
                            Number(p.active)
                    ).length;

                    return (
                        '<tr><td><span class="product-name"><span class="product-emoji">' +
                        esc(c.icon) +
                        "</span>" +
                        esc(c.name) +
                        "</span></td><td>" +
                        count +
                        ' active</td><td>' +
                        esc(c.sort_order) +
                        '</td><td><span class="status-pill ' +
                        (Number(c.active) ? "good" : "quiet") +
                        '">' +
                        (Number(c.active) ? "Active" : "Archived") +
                        '</span></td><td><button class="smallbtn" data-edit-cat="' +
                        c.id +
                        '">Edit</button></td></tr>'
                    );
                })
                .join("") +
            "</tbody></table>";
    }

    function visibleOrders() {
        const query = $("#orderSearch").value.trim().toLowerCase();
        const status = $("#orderStatus").value;
        const payment = $("#orderPayment").value;

        return data.orders.filter((o) => {
            const haystack = [
                o.order_ref,
                o.customer_name,
                o.customer_phone,
                o.customer_email,
                o.delivery_address,
            ]
                .join(" ")
                .toLowerCase();

            return (
                (!query || haystack.includes(query)) &&
                (!status || o.status === status) &&
                (!payment || o.payment_method === payment)
            );
        });
    }

    function drawOrders() {
        const steps = {
            confirmed: ["processing"],
            processing: ["shipped"],
            shipped: ["delivered"],
        };
        const orders = visibleOrders();

        $("#orderCount").textContent =
            orders.length + " shown Â· latest " + data.orders.length;
        $("#orders").innerHTML =
            '<table><thead><tr><th>Order</th><th>Customer & delivery</th><th>Items</th><th>Payment</th><th>Total</th><th>Status</th><th>Actions</th></tr></thead><tbody>' +
            (orders.length
                ? orders
                    .map((o) => {
                        const next = [...(steps[o.status] || [])];
                        const cancel =
                            o.payment_method === "cod" &&
                            o.payment_status === "unpaid" &&
                            ["confirmed", "processing"].includes(o.status);
                        const paid =
                            o.payment_method === "cod" &&
                            o.status === "delivered" &&
                            o.payment_status === "unpaid";
                        const review =
                            o.status === "review" &&
                            o.payment_status === "review" &&
                            o.payment_method === "sslcommerz";

                        if (cancel) next.push("cancelled");

                        const items = (o.items || [])
                            .map(
                                (item) =>
                                    "<div>" +
                                    esc(item.quantity) +
                                    " Ã— " +
                                    esc(item.product_name) +
                                    ' <small class="muted">(' +
                                    esc(item.unit) +
                                    ")</small></div>"
                            )
                            .join("");

                        return (
                            "<tr><td><b>" +
                            esc(o.order_ref) +
                            '</b><small class="d-block muted">' +
                            esc(o.created_at) +
                            "</small></td><td><b>" +
                            esc(o.customer_name) +
                            '</b><small class="d-block muted">' +
                            esc(o.customer_phone) +
                            " Â· " +
                            esc(o.customer_email) +
                            "<br>" +
                            esc(o.delivery_address) +
                            '</small></td><td><details class="details"><summary>' +
                            (o.items || []).length +
                            " item(s)</summary>" +
                            items +
                            '</details></td><td>' +
                            (o.payment_method === "cod"
                                ? "Cash on delivery"
                                : "SSLCommerz") +
                            '<small class="d-block muted">' +
                            esc(o.payment_status) +
                            "</small></td><td><b>" +
                            esc(money(o.total)) +
                            '</b></td><td><span class="status-pill ' +
                            (o.status === "delivered"
                                ? "good"
                                : o.status === "review" ||
                                    o.status === "pending_payment"
                                  ? "warn"
                                  : o.status === "cancelled"
                                    ? "quiet"
                                    : "") +
                            '">' +
                            esc(o.status.replaceAll("_", " ")) +
                            '</span></td><td><div class="order-actions">' +
                            (review
                                ? '<button class="smallbtn" data-approve="' +
                                  o.id +
                                  '">Review payment</button>'
                                : "") +
                            (next.length
                                ? "<select data-next=\"" +
                                  o.id +
                                  '" aria-label="Next order status">' +
                                  next
                                      .map(
                                          (n) =>
                                              '<option value="' +
                                              n +
                                              '">' +
                                              n.replaceAll("_", " ") +
                                              "</option>"
                                      )
                                      .join("") +
                                  '</select><button class="smallbtn" data-save-order="' +
                                  o.id +
                                  '">Update</button>'
                                : "") +
                            (paid
                                ? '<button class="smallbtn" data-paid="' +
                                  o.id +
                                  '">Mark paid</button>'
                                : "") +
                            (!next.length && !paid && !review
                                ? '<span class="muted">No action</span>'
                                : "") +
                            "</div></td></tr>"
                        );
                    })
                    .join("")
                : '<tr><td colspan="7" class="empty-cell">No orders match these filters.</td></tr>') +
            "</tbody></table>";
    }

    async function load() {
        try {
            data = await req("dashboard");
            drawStats();
            drawOverview();
            drawProducts();
            drawCategories();
            drawOrders();
            showError("");
        } catch (error) {
            showError(error.message);
        }
    }

    function editProduct(product) {
        openTab("products");
        const form = $("#productForm");
        form.reset();
        form.classList.remove("d-none");
        form.elements.id.value = product?.id || "";

        for (const key of [
            "name",
            "description",
            "price",
            "unit",
            "stock",
            "emoji",
            "badge",
            "sort_order",
            "active",
        ]) {
            form.elements[key].value =
                product?.[key] ??
                (key === "sort_order" ? 0 : key === "active" ? 1 : "");
        }

        if (product) form.elements.category_id.value = product.category_id;
        form.scrollIntoView({ behavior: "smooth", block: "center" });
    }

    function clearCategory() {
        const form = $("#categoryForm");
        form.reset();
        form.elements.id.value = "";
        form.elements.sort_order.value = (data?.categories.length || 0) + 1;
        form.elements.active.value = "1";
    }

    function exportOrders() {
        const rows = [
            [
                "Order",
                "Date",
                "Customer",
                "Phone",
                "Email",
                "Address",
                "Items",
                "Payment method",
                "Payment status",
                "Order status",
                "Total",
            ],
        ];

        visibleOrders().forEach((o) =>
            rows.push([
                o.order_ref,
                o.created_at,
                o.customer_name,
                o.customer_phone,
                o.customer_email,
                o.delivery_address,
                (o.items || [])
                    .map((i) => i.quantity + " x " + i.product_name)
                    .join("; "),
                o.payment_method,
                o.payment_status,
                o.status,
                o.total,
            ])
        );

        const csv = rows
            .map((row) =>
                row
                    .map(
                        (value) =>
                            '"' +
                            String(value ?? "").replaceAll('"', '""') +
                            '"'
                    )
                    .join(",")
            )
            .join("\r\n");
        const url = URL.createObjectURL(
            new Blob(["\ufeff" + csv], { type: "text/csv;charset=utf-8" })
        );
        const link = document.createElement("a");

        link.href = url;
        link.download = "freshcart-orders.csv";
        link.click();
        setTimeout(() => URL.revokeObjectURL(url), 1000);
    }

    $("#loginForm").onsubmit = async (event) => {
        event.preventDefault();

        try {
            const form = new FormData(event.currentTarget);
            const result = await req("login", {
                username: form.get("username"),
                password: form.get("password"),
            });

            token = result.csrf;
            $("#loginBox").classList.add("d-none");
            $("#app").classList.remove("d-none");
            $("#logout").classList.remove("d-none");
            await load();
        } catch (error) {
            $("#loginError").textContent = error.message;
            $("#loginError").classList.remove("d-none");
        }
    };

    $("#logout").onclick = async () => {
        try {
            await req("logout", {});
            location.reload();
        } catch (error) {
            showError(error.message);
        }
    };

    $("#refresh").onclick = load;
    document.querySelectorAll("[data-tab]").forEach(
        (button) => (button.onclick = () => openTab(button.dataset.tab))
    );
    document.querySelectorAll("[data-open-tab]").forEach(
        (button) => (button.onclick = () => openTab(button.dataset.openTab))
    );

    $("#newProduct").onclick = () => editProduct(null);
    $("#cancelProduct").onclick = () =>
        $("#productForm").classList.add("d-none");
    $("#productSearch").oninput = drawProducts;
    $("#productStatus").onchange = drawProducts;
    $("#orderSearch").oninput = drawOrders;
    $("#orderStatus").onchange = drawOrders;
    $("#orderPayment").onchange = drawOrders;
    $("#exportOrders").onclick = exportOrders;

    $("#productForm").onsubmit = async (event) => {
        event.preventDefault();
        const values = Object.fromEntries(new FormData(event.currentTarget));
        values.active = values.active === "1";

        try {
            await req("save-product", values);
            $("#productForm").classList.add("d-none");
            await load();
        } catch (error) {
            showError(error.message);
        }
    };

    $("#products").onclick = async (event) => {
        const edit = event.target.closest("[data-edit]");
        const archive = event.target.closest("[data-archive]");
        const restore = event.target.closest("[data-restore]");

        if (edit) {
            editProduct(
                data.products.find(
                    (p) => Number(p.id) === Number(edit.dataset.edit)
                )
            );
        }

        if (
            archive &&
            confirm("Archive this product? It will no longer appear in the shop.")
        ) {
            try {
                await req("archive-product", {
                    id: Number(archive.dataset.archive),
                });
                await load();
            } catch (error) {
                showError(error.message);
            }
        }

        if (restore) {
            const product = data.products.find(
                (p) => Number(p.id) === Number(restore.dataset.restore)
            );
            try {
                await req("save-product", { ...product, active: true });
                await load();
            } catch (error) {
                showError(error.message);
            }
        }
    };

    $("#categoryForm").onsubmit = async (event) => {
        event.preventDefault();
        const values = Object.fromEntries(new FormData(event.currentTarget));
        values.active = values.active === "1";

        try {
            await req("save-category", values);
            clearCategory();
            await load();
        } catch (error) {
            showError(error.message);
        }
    };

    $("#cancelCategory").onclick = clearCategory;
    $("#categories").onclick = (event) => {
        const button = event.target.closest("[data-edit-cat]");
        if (!button) return;

        const category = data.categories.find(
            (item) => Number(item.id) === Number(button.dataset.editCat)
        );
        const form = $("#categoryForm");

        form.elements.id.value = category.id;
        form.elements.name.value = category.name;
        form.elements.icon.value = category.icon;
        form.elements.sort_order.value = category.sort_order;
        form.elements.active.value = Number(category.active) ? "1" : "0";
        form.scrollIntoView({ behavior: "smooth", block: "center" });
    };

    $("#orders").onclick = async (event) => {
        const save = event.target.closest("[data-save-order]");
        const paid = event.target.closest("[data-paid]");
        const approve = event.target.closest("[data-approve]");

        try {
            if (save) {
                const status = $('[data-next="' + save.dataset.saveOrder + '"]').value;
                if (
                    status === "cancelled" &&
                    !confirm(
                        "Cancel this unpaid cash order and return its items to stock?"
                    )
                ) {
                    return;
                }

                await req("update-order", {
                    id: Number(save.dataset.saveOrder),
                    status,
                });
                await load();
            }

            if (paid) {
                if (
                    !confirm("Mark this delivered cash order as paid?")
                ) {
                    return;
                }

                await req("mark-cod-paid", {
                    id: Number(paid.dataset.paid),
                });
                await load();
            }

            if (approve) {
                if (
                    !confirm(
                        "Approve the reviewed payment and reserve stock for this order?"
                    )
                ) {
                    return;
                }

                await req("approve-review", {
                    id: Number(approve.dataset.approve),
                });
                await load();
            }
        } catch (error) {
            showError(error.message);
        }
    };

    $("#lowStock").onclick = (event) => {
        const button = event.target.closest("[data-stock-product]");
        if (button) {
            editProduct(
                data.products.find(
                    (product) =>
                        Number(product.id) ===
                        Number(button.dataset.stockProduct)
                )
            );
        }
    };

    (async () => {
        try {
            const auth = await req("auth");
            token = auth.csrf;
            $("#loginBox").classList.remove("d-none");

            const help = $("#loginHelp");
            const submit = $('#loginForm button[type=submit]');

            if (auth.demo) {
                help.textContent = "Local demo sign-in: admin / admin123.";
            } else if (!auth.configured) {
                help.textContent =
                    "Admin sign-in is not configured. Set ADMIN_USERNAME and ADMIN_PASSWORD in the server environment.";
                submit.disabled = true;
            } else {
                help.textContent =
                    "Use the admin credentials configured for this server.";
            }

            if (auth.authenticated) {
                $("#loginBox").classList.add("d-none");
                $("#app").classList.remove("d-none");
                $("#logout").classList.remove("d-none");
                await load();
            }
        } catch (error) {
            $("#loginBox").classList.remove("d-none");
            $("#loginError").textContent = error.message;
            $("#loginError").classList.remove("d-none");
        }
    })();
})();
