import { BaseControl, __experimentalVStack as VStack, CheckboxControl } from '@wordpress/components';

/**
 * Create the custom checkboxes field.
 *
 * The description of each option is HTML, which has been filtered with
 * wp_kses_post() in Setting::build_field_descriptor().
 *
 * @param {Array} options The checkbox options (value, label, description).
 * @return {Function} The Edit component.
 */
export function createCheckboxListEdit( options ) {
  return function CheckboxListEdit( { field, data, onChange } ) {
    const raw = field.getValue( { item: data } ) ?? {};
    const selected = Array.isArray( raw )
      ? raw.map( String )
      : Object.keys( raw ).filter( ( k ) => raw[ k ] );

    const toggleOption = ( optionValue, isChecked ) => {
      const next = isChecked
        ? [ ...selected, optionValue ]
        : selected.filter( ( v ) => v !== optionValue );
      const map = {};
      next.forEach( ( k ) => {
        map[ k ] = 1;
      } );
      onChange( { [ field.id ]: map } );
    };

    return (
      <fieldset>
        <VStack spacing={ 2 }>
          <legend><BaseControl.VisualLabel>{ field.label }</BaseControl.VisualLabel></legend>
          { options.map( ( option ) => (
            <CheckboxControl
              key={ option.value }
              label={ option.label }
              help={ option.description ? (
                <span dangerouslySetInnerHTML={ { __html: option.description } } />
              ) : undefined }
              checked={ selected.includes( option.value ) }
              onChange={ ( isChecked ) => toggleOption( option.value, isChecked ) }
              disabled={ !! field.readOnly }
            />
          ) ) }
          { field.description && (
            <p className="components-base-control__help esfw-checkboxes__help">{ field.description }</p>
          ) }
        </VStack>
      </fieldset>
    );
  };
}
