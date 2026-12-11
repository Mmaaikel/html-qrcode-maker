<?php namespace Mmaaikel\HtmlQrcodeMaker\Qr;

	use chillerlan\QRCode\Common\EccLevel;
	use chillerlan\QRCode\Data\QRMatrix;
	use chillerlan\QRCode\Output\QRGdImagePNG;
	use chillerlan\QRCode\Output\QRMarkupHTML;
	use chillerlan\QRCode\Output\QRMarkupSVG;
	use chillerlan\QRCode\QRCode;
	use chillerlan\QRCode\QROptions;
	use ReflectionClass;

	class Qr {
		
		const BARCODE_GENERATE_TYPE_SVG = 'svg';
		const BARCODE_GENERATE_TYPE_PNG = 'png';
		const BARCODE_GENERATE_TYPE_HTML = 'html';
		
		public static function create_barcode_image( $code, $options = [] ) {
			$type = self::get( $options, 'type', self::BARCODE_GENERATE_TYPE_PNG );
			$scale = self::get( $options, 'scale', 5 );
			$style = self::get( $options, 'style', 'light' );
			
			switch( $type ) {
				case self::BARCODE_GENERATE_TYPE_SVG:
					$output_interface = QRMarkupSVG::class;
					break;
				
				case self::BARCODE_GENERATE_TYPE_PNG:
					$output_interface = QRGdImagePNG::class;
					break;
				
				case self::BARCODE_GENERATE_TYPE_HTML:
				default:
					$type = self::BARCODE_GENERATE_TYPE_HTML;
					$output_interface = QRMarkupHTML::class;
			}
			
			$qr_options = [
				'outputInterface' => $output_interface,
				'eccLevel'        => EccLevel::L,
				'scale'           => (int) $scale,
				// SVG and PNG come back as a base64 data URI, HTML as markup
				'outputBase64'    => $type !== self::BARCODE_GENERATE_TYPE_HTML,
			];
			
			// Dark style: white modules without a background, for use on dark surfaces
			if( $style === 'dark' )
			{
				$qr_options['drawLightModules'] = false;
				$qr_options['moduleValues'] = self::dark_module_values( $type === self::BARCODE_GENERATE_TYPE_PNG ? [ 255, 255, 255 ] : '#fff' );
				
				if( $type === self::BARCODE_GENERATE_TYPE_PNG )
				{
					$qr_options['imageTransparent'] = true;
				}
			}
			
			$generated_barcode = ( new QRCode( new QROptions( $qr_options ) ) )->render( $code );
			
			// HTML output is already wrapped in <div class="qrcode">
			return self::create_barcode_image_img( $generated_barcode, $type );
		}
		
		// Colour every dark module type (data, finder, alignment, ...) the same
		private static function dark_module_values( $color ) {
			$values = [];
			
			foreach( ( new ReflectionClass( QRMatrix::class ) )->getConstants() as $name => $value )
			{
				if( str_starts_with( $name, 'M_' ) && str_ends_with( $name, '_DARK' ) && is_int( $value ) )
				{
					$values[ $value ] = $color;
				}
			}
			
			return $values;
		}
		
		private static function create_barcode_image_img( $barcode, $type ) {
			switch( true ) {
				case str_starts_with( $barcode, 'data:' ):
					return sprintf('<img src="%s">', $barcode );
				
				case $type === self::BARCODE_GENERATE_TYPE_PNG:
					return sprintf('<img src="data:image/png;base64,%s">', base64_encode( $barcode ) );
				
				default:
					return $barcode;
			}
		}
		
		private static function get( $array, $variable, $return_missing = false ) {
			return isset( $array[ $variable ] ) && ( !empty( $array[ $variable ] ) || ( is_string( $array[ $variable ] ) && $array[ $variable ] === '0' ) || is_int( $array[ $variable ] ) || is_bool( $array[ $variable ] ) ) ? $array[ $variable ] : $return_missing;
		}
	}
