(()=>{
    const KEY='freshcart_basket_v1',
    $=s=>document.querySelector(s),
    state={
        products:[],
        categories:[],
        category:'all',
        query:'',
        sort:'featured',
        stock:false,
        cart:(()=>{
            try{
                return JSON.parse(localStorage.getItem(KEY)||'{}')
            }
            catch(_){
                return {
                }
            }
        })()
    },
    money=n=>'৳'+
    Number(n||0).toLocaleString('en-BD', {
        maximumFractionDigits:0
    }),
    esc=s=>String(s??'').replace(/[&<>"']/g,c=>({
        '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'
    }
    [c])),
    save=()=>localStorage.setItem(KEY,JSON.stringify(state.cart)),
    product=id=>state.products.find(p=>Number(p.id)===Number(id)),
    toast=(s,err=false)=>{
        $('#toastMessage').textContent=s;
        $('#appToast').classList.toggle('toast-error',err);
        bootstrap.Toast.getOrCreateInstance($('#appToast'),{
            delay:2600
        }).show()
    };
    function drawCats(){
        let a=[{
                id:'all',
                name:'Everything',
                icon:'✦'
            },
            ...state.categories.map(c=>({
                id:String(c.id),name:c.name,icon:c.icon
            }))];
        $('#categoryList').innerHTML=a.map(c=>'<button class="category-chip '+
        (String(state.category)===String(c.id)?'active':'')+
        '" data-cat="'+
        esc(c.id)+
        '"><span>'+
        esc(c.icon)+
        '</span>'+
        esc(c.name)+
        '</button>').join('');
        document.querySelectorAll('[data-cat]').forEach(b=>b.onclick=()=>{
            state.category=b.dataset.cat; drawCats(); render()
        })
    }
    function listProducts(){
        let a=state.products.filter(p=>(state.category==='all'||String(p.category_id)===String(state.category))&&(p.name+
        ' '+
        p.description+
        ' '+
        p.category_name).toLowerCase().includes(state.query.toLowerCase())&&(!state.stock||Number(p.stock)>0));
        if(state.sort==='price-low')a.sort((x,y)=>x.price-y.price);
        if(state.sort==='price-high')a.sort((x,y)=>y.price-x.price);
        if(state.sort==='name')a.sort((x,y)=>x.name.localeCompare(y.name));
        return a
    }
    function totals(){
        let sub=0;
        Object.entries(state.cart).forEach(([id,q])=>{
            let p=product(id); if(p)sub+=Number(p.price)*Number(q)
        });
        sub=Math.round(sub);
        let d=sub>=1500?0:(sub?60:0);
        return{
            sub,
            d,
            total:sub+
            d
        }
    }
    function render(){
        let a=listProducts();
        $('#resultCount').textContent=a.length;
        $('#emptyState').classList.toggle('d-none',!!a.length);
        $('#productGrid').innerHTML=a.map((p,i)=>{
            let out=Number(p.stock)<1,q=Number(state.cart[p.id]||0); return '<article class="product-card" style="--delay:'+
            i*25+
            'ms"><div class="product-art art-'+
            esc(p.category_slug)+
            '">'+
            (p.badge?'<span class="badge-tag">'+
            esc(p.badge)+
            '</span>':'')+
            '<span class="emoji">'+
            esc(p.emoji)+
            '</span><span class="stock '+
            (out?'':'available')+
            '">'+
            (out?'Out of stock':'● In stock')+
            '</span></div><div class="product-info"><small>'+
            esc(p.category_name)+
            '</small><h3>'+
            esc(p.name)+
            '</h3><p>'+
            esc(p.description)+
            '</p><div class="product-bottom"><strong>'+
            money(p.price)+
            ' <small>/ '+
            esc(p.unit)+
            '</small></strong>'+
            (out?'<button class="add sold" disabled>Unavailable</button>':'<button class="add" data-add="'+
            p.id+
            '"><i class="bi bi-plus-lg"></i> '+
            (q?q+
            ' in basket':'Add')+
            '</button>')+
            '</div></div></article>'
        }).join('');
        document.querySelectorAll('[data-add]').forEach(b=>b.onclick=()=>add(Number(b.dataset.add)));
        renderCart()
    }
    function add(id){
        let p=product(id),
        q=Number(state.cart[id]||0);
        if(!p||!Number(p.stock))return;
        if(q>=Number(p.stock))return toast('That’s all we have in stock today.',true);
        state.cart[id]=q+
        1;
        save();
        render();
        toast(p.name+
        ' added to your basket')
    }
    function renderCart(){
        let entries=Object.entries(state.cart).filter(([id,q])=>product(id)&&Number(q)>0),
        count=entries.reduce((n,[,q])=>n+
        Number(q),0);
        $('#cartCount').textContent=count;
        $('#drawerCount').textContent='('+
        count+
        ')';
        $('#cartEmpty').classList.toggle('d-none',entries.length>0);
        $('#cartFooter').classList.toggle('d-none',!entries.length);
        $('#cartItems').innerHTML=entries.map(([id,q])=>{
            let p=product(id),out=Number(p.stock)<Number(q); return '<div class="cart-item"><span class="cart-emoji">'+
            esc(p.emoji)+
            '</span><div><strong>'+
            esc(p.name)+
            '</strong><small>'+
            money(p.price)+
            ' / '+
            esc(p.unit)+
            '</small>'+
            (out?'<small class="warning">Only '+
            p.stock+
            ' available</small>':'')+
            '<div class="quantity"><button data-q="'+
            id+
            '" data-d="-1">−</button><span>'+
            q+
            '</span><button data-q="'+
            id+
            '" data-d="1" '+
            (Number(q)>=Number(p.stock)?'disabled':'')+
            '>+</button></div></div><div class="cart-item-end"><b>'+
            money(p.price*q)+
            '</b><button data-remove="'+
            id+
            '" aria-label="Remove"><i class="bi bi-trash3"></i></button></div></div>'
        }).join('');
        document.querySelectorAll('[data-q]').forEach(b=>b.onclick=()=>change(Number(b.dataset.q),Number(b.dataset.d)));
        document.querySelectorAll('[data-remove]').forEach(b=>b.onclick=()=>{
            delete state.cart[b.dataset.remove]; save(); render(); toast('Item removed')
        });
        let t=totals();
        $('#subtotalValue').textContent=money(t.sub);
        $('#deliveryValue').textContent=t.d?'৳60':(t.sub?'Free':'৳0');
        $('#totalValue').textContent=money(t.total);
        $('#checkoutTotal').textContent=money(t.total);
        $('#deliveryHint').textContent=t.sub>=1500?'Your delivery is on us!':t.sub?'Add '+
        money(1500-t.sub)+
        ' for free delivery.':'Add fresh picks to get started.';
        $('#checkoutButton').disabled=!entries.length||entries.some(([id,q])=>Number(product(id).stock)<Number(q))
    }
    function change(id,d){
        let p=product(id),
        q=Number(state.cart[id]||0);
        if(d>0&&(!p||q>=Number(p.stock)))return toast('That’s all we have in stock today.',true);
        if(q+
        d<1)delete state.cart[id];
        else state.cart[id]=q+
        d;
        save();
        render()
    }
    async function load(){
        try{
            let r=await fetch('api.php?action=products'),
            data=await r.json();
            if(!r.ok)throw Error();
            state.products=data.products;
            state.categories=data.categories;
            state.cart=Object.fromEntries(Object.entries(state.cart).filter(([id])=>product(id)));
            save();
            drawCats();
            render()
        }
        catch(_){
            $('#loadError').classList.remove('d-none')
        }
    }
    function search(v){
        state.query=v.trim();
        if(document.activeElement!==$('#searchInput'))$('#searchInput').value=v;
        if(document.activeElement!==$('#mobileSearchInput'))$('#mobileSearchInput').value=v;
        render()
    }
    $('#searchInput').oninput=e=>search(e.target.value);
    $('#mobileSearchInput').oninput=e=>search(e.target.value);
    $('#sortSelect').onchange=e=>{
        state.sort=e.target.value;
        render()
    };
    $('#inStockOnly').onchange=e=>{
        state.stock=e.target.checked;
        render()
    };
    $('#clearFilters').onclick=()=>{
        state.category='all';
        state.query='';
        state.sort='featured';
        state.stock=false;
        $('#searchInput').value='';
        $('#mobileSearchInput').value='';
        $('#sortSelect').value='featured';
        $('#inStockOnly').checked=false;
        drawCats();
        render()
    };
    $('#resetSearch').onclick=()=>$('#clearFilters').click();
    $('#checkoutButton').onclick=()=>{
        bootstrap.Offcanvas.getOrCreateInstance($('#cartPanel')).hide();
        $('#checkoutError').classList.add('d-none');
        bootstrap.Modal.getOrCreateInstance($('#checkoutModal')).show()
    };
    $('#checkoutForm').onsubmit=async e=>{
        e.preventDefault();
        let btn=$('#placeOrderButton'),
        err=$('#checkoutError'),
        f=new FormData(e.currentTarget);
        err.classList.add('d-none');
        btn.disabled=true;
        btn.textContent='Preparing your order…';
        let payload={
            customer:{
                name:f.get('name'),
                phone:f.get('phone'),
                email:f.get('email'),
                address:f.get('address')
            },
            payment_method:f.get('payment_method'),
            items:Object.entries(state.cart).map(([id,quantity])=>({
                id:Number(id),quantity:Number(quantity)
            }))
        };
        try{
            let r=await fetch('api.php?action=checkout',{
                method:'POST',headers:{
                    'Content-Type':'application/json'
                },body:JSON.stringify(payload)
            }),
            data=await r.json();
            if(!r.ok)throw Error(data.error);
            if(data.method==='sslcommerz'){
                location.assign(data.gateway_url);
                return
            }
            state.cart={
            };
            save();
            render();
            bootstrap.Modal.getOrCreateInstance($('#checkoutModal')).hide();
            e.currentTarget.reset();
            toast('Order '+
            data.order_ref+
            ' placed. Pay on delivery!')
        }
        catch(ex){
            err.textContent=ex.message||'Please try again.';
            err.classList.remove('d-none')
        }
        finally{
            btn.disabled=false;
            btn.innerHTML='Place order <i class="bi bi-arrow-right"></i>'
        }
    };
    $('#newsletterForm').onsubmit=e=>{
        e.preventDefault();
        e.currentTarget.reset();
        toast('Fresh notes coming soon!')
    };
    let params=new URLSearchParams(location.search),
    payment=params.get('payment');
    if(payment==='success'){
        state.cart={
        };
        save();
        history.replaceState({
        },'',location.pathname);
        setTimeout(()=>toast('Payment received. Order '+
        (params.get('order')||'')+
        ' confirmed.'),350)
    }
    else if(['failed','cancelled','review'].includes(payment)){
        history.replaceState({
        },'',location.pathname);
        setTimeout(()=>toast(payment==='review'?'Payment received; this order needs a quick review.':'Payment not completed. Your basket is still here.',true),350)
    }
    $('#year').textContent=new Date().getFullYear();
    load()
})();
