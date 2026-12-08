// Marca en diagonal todas las páginas de un documento jsPDF. Llamar justo antes de guardar.
export function marcarDemo(doc, activo = import.meta.env?.VITE_DEMO_MODE === 'true') {
    if (!activo) return;

    const angulo = 35;
    const rad = (angulo * Math.PI) / 180;

    for (let pagina = 1; pagina <= doc.getNumberOfPages(); pagina++) {
        doc.setPage(pagina);
        const ancho = doc.internal.pageSize.getWidth();
        const alto = doc.internal.pageSize.getHeight();

        doc.saveGraphicsState();
        doc.setGState(new doc.GState({ opacity: 0.25 }));
        doc.setFont('helvetica', 'bold');
        doc.setFontSize(40);
        doc.setTextColor(185, 28, 28);

        ['DEMOSTRACIÓN', 'SIN VALIDEZ OFICIAL'].forEach((linea, i) => {
            const mitad = doc.getTextWidth(linea) / 2;
            const desplazamiento = (i - 0.5) * alto * 0.07;
            doc.text(
                linea,
                ancho / 2 - mitad * Math.cos(rad) + desplazamiento * Math.sin(rad),
                alto / 2 + mitad * Math.sin(rad) + desplazamiento * Math.cos(rad),
                { angle: angulo },
            );
        });

        doc.restoreGraphicsState();
    }
}
