window.icsReceipt = (() => {
  const assetBase = new URL('../', document.currentScript.src);

  function imageSource(image) {
    if (!image || /(?:gcash_qr|pending_receipt)\./i.test(image)) return '';
    if (/^data:image\/(?:jpeg|png|webp|gif);base64,/i.test(image)) return image;
    if (/^https?:\/\//i.test(image)) return image;
    if (/^\/?(?:uploads\/receipts|images)\//i.test(image)) return new URL(image.replace(/^\//, ''), assetBase).href;
    return '';
  }

  function canConfirm(record) {
    return Boolean(record.payment_reference && ['Test Payment', 'Verified'].includes(record.payment_status));
  }

  function reference(record) {
    return [record.payment_reference_label || 'Payment Reference', record.wallet_reference || record.payment_reference];
  }

  function fromSession(session, image = null) {
    const isPayMongo = session.provider === 'paymongo' || Boolean(session.paymongo_session_id);
    const label = session.wallet_reference
      ? (session.method === 'Maya Online' ? 'Maya Ref' : 'GCash Ref')
      : (isPayMongo ? 'PayMongo Payment ID' : 'Demo Reference');
    return {
      student_name: session.student_name,
      total_amount: session.amount,
      payment_method: session.method,
      payment_status: session.is_test ? 'Test Payment' : 'Verified',
      payment_reference: session.reference_number,
      payment_reference_label: label,
      wallet_reference: session.wallet_reference,
      receipt_image: image,
      paid_display: session.paid_display
    };
  }

  function confirmationImage(record) {
    const canvas = document.createElement('canvas');
    const details = [
      ['Payment method', record.payment_method],
      ['Reservation code', record.ref_code],
      reference(record),
      ['Completed on', record.paid_display]
    ].filter(([, value]) => value);
    canvas.width = 1200;
    canvas.height = 380 + details.length * 100;
    const ctx = canvas.getContext('2d');
    ctx.fillStyle = '#fff';
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    ctx.fillStyle = '#611b30';
    ctx.fillRect(0, 0, canvas.width, 164);
    ctx.fillStyle = '#fff';
    ctx.font = '600 25px system-ui';
    ctx.fillText('ICS APPAREL & MERCH', 58, 58);
    ctx.font = '700 46px system-ui';
    ctx.fillText(record.payment_status === 'Test Payment' ? 'Test payment confirmation' : 'Payment confirmation', 58, 122, 1084);
    ctx.fillStyle = '#171827';
    ctx.font = '700 52px system-ui';
    ctx.fillText('PHP ' + Number(record.total_amount).toFixed(2), 58, 245);
    details.forEach(([label, value], index) => {
      const y = 315 + index * 100;
      ctx.fillStyle = '#51546a';
      ctx.font = '600 25px system-ui';
      ctx.fillText(label, 58, y);
      ctx.fillStyle = '#171827';
      ctx.font = '600 33px system-ui';
      ctx.fillText(String(value), 58, y + 42, 1084);
    });
    ctx.fillStyle = '#51546a';
    ctx.font = '600 26px system-ui';
    ctx.fillText(record.payment_status === 'Test Payment' ? 'No money was charged.' : 'Issued by the ICS Merch store.', 58, canvas.height - 30);
    return canvas.toDataURL('image/png');
  }

  function show(record) {
    const text = (id, value) => { document.getElementById(id).textContent = value; };
    const [label, value] = reference(record);
    text('receipt-view-ref', record.ref_code || 'Assigned after checkout');
    text('receipt-view-student', record.student_name || 'Student');
    text('receipt-view-amount', '₱' + Number(record.total_amount || 0).toFixed(2));
    text('receipt-view-method', record.payment_method || 'Payment');
    text('receipt-view-payment-status', record.payment_status || '');
    text('receipt-view-payment-ref-label', label);
    text('receipt-view-payment-ref', value || 'Not provided');

    const img = document.getElementById('receipt-view-img');
    const link = document.getElementById('receipt-view-download-link');
    const empty = document.getElementById('receipt-view-empty-notice');
    const toolbar = document.getElementById('receipt-zoom-toolbar');
    const renderImage = (src, subtitle) => {
      text('receipt-view-subtitle', subtitle);
      img.classList.toggle('hidden', !src);
      link.classList.toggle('hidden', !src);
      empty.classList.toggle('hidden', Boolean(src));
      toolbar.classList.toggle('hidden', !src);
      if (src) {
        img.src = src;
        link.href = src;
        const webp = /^data:image\/webp|\.webp(?:$|\?)/i.test(src);
        const png = /^data:image\/png|\.png(?:$|\?)/i.test(src);
        const gif = /^data:image\/gif|\.gif(?:$|\?)/i.test(src);
        link.download = 'payment-receipt.' + (png ? 'png' : webp ? 'webp' : gif ? 'gif' : 'jpg');
      } else {
        img.removeAttribute('src');
        link.removeAttribute('href');
      }
    };
    const showConfirmation = () => {
      img.onerror = null;
      const canGenerate = canConfirm(record);
      renderImage(canGenerate ? confirmationImage(record) : '', canGenerate ? 'ICS payment confirmation' : 'Payment details');
    };
    const uploaded = imageSource(record.receipt_image);
    if (uploaded) {
      img.onerror = showConfirmation;
      renderImage(uploaded, record.payment_status === 'Preview' ? 'Product image' : 'Uploaded payment screenshot');
    } else {
      showConfirmation();
    }
  }

  return {
    imageSource, reference, fromSession, confirmationImage, show,
    hasDetails: record => Boolean(record.wallet_reference || record.payment_reference || imageSource(record.receipt_image))
  };
})();
