<?php
/**
 * Plugin Name: softetic-barcode-reader
 * Plugin URI: https://www.softetic.net
 * Description: Cihazınızın kamerası kullanılarak barcode okumanızı ve stok düşmenizi sağlar
 * Version: 1.0.0
 * Author: Burak Usluer
 * Author URI: https://www.burakusluer.com.tr
 * Plugin URI: #
 * Text Domain: softetic-barcode-reader
 * WC requires at least: 4.9
 * WC tested up to: 5.6
 * Requires PHP: 7.4
 */

add_action( "admin_menu", "softetic_barcode_reader_function" );

add_action("wp_ajax_create_softetic_order",function (){


    header('Access-Control-Allow-Origin: *');
    header("Content-type: application/json; charset=utf-8");
    $_POST=!empty($_POST) ? $_POST : file_get_contents("php://input");
    if (isset($_POST) && !empty($_POST)){
        $data=json_decode($_POST,true)['data'];
        $order=new WC_Order();
        foreach ($data as $productIdQuantity) {
            // region #test
//            $productIdQuantity['id']=10388;
            //endregion
            $order->add_product(new WC_Product($productIdQuantity['id']),$productIdQuantity['quantity']);
        }
        $order->set_billing_address(array(
                'first_name'=>"Softetic_Program",
                'last_name'=>"Barcode",
                'email'=>'info@softetic.com',
                'phone'=>'+905076282302',
                'address_1'=>'İsmet Kaptan Mah. Hürriyet Bulv. Kavala Plaza No:4/1 Kat:4/406 Konak/İzmir',
                'address_2'=>'Tekeli Fevzi Çakmak, 10032. Sk. No 2, İtob Osb/Menderes/İzmir',
                'city'=>'İzmir',
                'state'=>'TR35',
                'country'=>'TR'
        ));
        $order->add_meta_data("billing_tc","25907062562");
        $order->add_meta_data("billing_vd","1111111111");
        $order->calculate_totals();
        $order->save();
        $order->update_status("completed","Softetic Barcode Order",true);
        $response['success']=$order->set_status("completed","Softetic Barcode Order",true);
        $order->save();
        do_action("woocommerce_order_status_changed",$order->get_id(),"pending",$order->get_status(),$order);
        echo json_encode($response);

    }
    die();
});



define( "softetic_barcode_reader_file_directory", plugin_dir_url( __FILE__ ) );
function softetic_barcode_reader_function() {
	add_menu_page( "Softetic Barkod Okuyucu", "softetic-barcode-reader", "manage_options", "softetic-barcode-reader-slug", function () {
		?>
        <div class="wrap">
        <h2>Barcode Softetic</h2>
	<?php
	settings_errors(); //bir hata alırsak burada gösterilecek
	$activeTab = isset( $_GET['tab'] ) ? $_GET['tab'] : 'ayarlar-tab';
	?>
        <div class="nav-tab-wrapper">
            <a href="?page=softetic-barcode-reader-slug&tab=ayarlar-tab"
               class="nav-tab <?php echo $activeTab == 'ayarlar-tab' ? "nav-tab-active" : '' ?>">Barcode Okuyucu</a>
        </div>
        <!--region ayarlar-tab-->
	<?php if ( $activeTab = 'ayarlar-tab' || $activeTab = "/" || $activeTab == "" ) { ?>
        <div id="reader" style="width: 400px; margin-right: auto; margin-left: auto;"></div>

<style>
table{
    margin-right: auto;
    margin-left: auto;
    margin-top: 5rem;
}
tr:nth-child(even){
background-color: #CCC;
}
tr:nth-child(odd){
background-color: #FFF;
}
th,td{
border: 1px solid;
min-width: 10rem;
text-align: center;
}
</style>
<div style="overflow: scroll; height: 20rem;">
<table style="border: solid 1px">
    <thead>
        <tr>
            <th>Ürün Id/Barkod</th>
            <th>Adedi</th>
            <th>Arttır/Azalt</th>
            <th>Ürünü Listeden Çıkar</th>
        </tr>
    </thead>
    <tbody id="tbodyOfCheckout">

    </tbody>
</table>
</div>
<div style="display: flex;justify-content: center;">
<button style="font-weight: bolder;font-size: 2rem;background-color: lightblue;padding: 3rem;width: 50%" onclick="ajaxAction()">Sipariş Oluştur</button>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

        <script src="https://unpkg.com/html5-qrcode"
                type="text/javascript"></script>
        <script>

            function ajaxAction() {
                xmlHttpRequest.open("POST","admin-ajax.php?action=create_softetic_order");
                xmlHttpRequest.setRequestHeader("Content-Type", "application/json;charset=UTF-8");
                let request={'data':[]};
                const tableRows=tbody.querySelectorAll("tr");
                for(let i = 0; i < tableRows.length; i++) {
                    const dimensions=tableRows[i].querySelectorAll("td");
                    request.data.push({'id':dimensions[0].innerHTML,'quantity':dimensions[1].innerHTML})
                }
                xmlHttpRequest.send(JSON.stringify(request));
            }
            function onScanSuccess(decodedText, decodedResult) {

                // handle the scanned code as you like, for example:
                addTable(decodedText);
                window.setTimeout(function() {
                  html5QrcodeScanner.resume();
                },5000)
                html5QrcodeScanner.pause(true, true);

            }


            function onScanFailure(error) {
                // handle scan failure, usually better to ignore and keep scanning.
                // for example:
                console.warn(`Code scan error = ${error}`);
            }

            function tableIncrement(el){

              const quantityTd= el.closest("tr").querySelectorAll("td")[1];
              const quantity=Number(quantityTd.innerHTML);
              quantityTd.innerHTML=(1+quantity).toString();
            }
            function tableDecrement(el){
              const quantityTd= el.closest("tr").querySelectorAll("td")[1];
              const quantity=Number(quantityTd.innerHTML);
              if (quantity>1){
                quantityTd.innerHTML=(quantity-1).toString();
              }
            }
            function tableRemove(el) {
              el.closest("tr").remove();
            }

            function addTable(id){
                const selectedTr=document.getElementById(id);
                if (selectedTr!==undefined && selectedTr!=null){
                    tableIncrement(selectedTr.querySelector("td"));
                }else {
                    tbody.insertAdjacentHTML("afterbegin",`        <tr id="${id}">
            <td>${id}</td>
            <td>1</td>
            <td style="display: flex;justify-content: space-evenly">
            <button onclick="tableIncrement(this)">+</button>
            <button onclick="tableDecrement(this)">-</button></td>
            <td><button onclick="tableRemove(this)" style="background: red;width: 75%">X</button></td>
        </tr>`);
                }

            }

            const Wrap = document.querySelector(".wrap");
            const html5QrcodeScanner = new Html5QrcodeScanner(
                "reader",
                {fps: 10, qrbox: {width: 250, height: 250}},
                /* verbose= */ false);
            html5QrcodeScanner.render(onScanSuccess, onScanFailure);
            const table=document.querySelector("table");
            const tbody=document.querySelector("#tbodyOfCheckout");
            const xmlHttpRequest=new XMLHttpRequest();

            xmlHttpRequest.addEventListener("readystatechange",function() {
                if (xmlHttpRequest.status===200 && xmlHttpRequest.readyState===4){
                    console.log(xmlHttpRequest.response);
                }

            });
        </script>
		<?php
		?>
	<?php } ?>
        <!--endregion-->
		<?php
	}, "dashicons-shortcode" );
}
add_action( 'admin_enqueue_scripts', function (){
wp_enqueue_script("barcodeCreate",softetic_barcode_reader_file_directory."js/allBarcode.js");

});




//region show-create barcode for products and variants
add_action( "woocommerce_product_after_variable_attributes", function ( $loop, $variation_data, $variation ) {
	if ( $variation instanceof WP_Post ) {
		?>
		<svg id="b-<?php echo $variation->ID;?>"></svg><script>JsBarcode("#b-<?php echo $variation->ID;?>", <?php echo $variation->ID;?>);</script>
		<?php
	}
}, 10, 3 );

add_filter("woocommerce_product_data_tabs",function ($tabs){

    	$tabs['softetic'] = array(
        'label'     => "Barkod'u göster",
		'target' 	=> "barcode_softetic",
		'priority' 	=> 50,
        'class'=>[],
        'callback'=>"barcode_softetic_product_tab_content"
	);

	return $tabs;
});
add_filter( 'woocommerce_product_data_panels', 'barcode_softetic_product_tab_content' ); // WC 2.6 and up

function barcode_softetic_product_tab_content(){?>
	 <div id="barcode_softetic" style="display: flex;align-items: center;justify-content: center;height: 300px;" class="panel woocommerce_options_panel">
       <svg id="b-<?php echo get_the_ID();?>"></svg><script>JsBarcode("#b-<?php echo get_the_ID();?>", <?php echo get_the_ID();?>);</script>
    </div><?php

}
//endregion