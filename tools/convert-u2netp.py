"""U2-Net (u2netp) ONNX -> kis gráfleírás + 16 bites súlyok az assets/js/ai-cutout.js számára.

    pip install onnx numpy
    python3 tools/convert-u2netp.py u2netp.onnx assets/models/u2netp
"""
import json, sys
import numpy as np
import onnx
from onnx import numpy_helper, helper

source, target = sys.argv[1:3]
graph = onnx.load(source).graph
weights = {w.name: numpy_helper.to_array(w) for w in graph.initializer}
attrs = lambda node: {a.name: helper.get_attribute_value(a) for a in node.attribute}
final = graph.output[0].name

# Csak az első kimenethez (az összesített maszkhoz) vezető műveletek kellenek.
producer = {out: node for node in graph.node for out in node.output}
ops, blob, seen, offset = [], [], set(), 0

def real_inputs(node):
    if node.op_type in ('Resize', 'Conv', 'Relu', 'MaxPool', 'Sigmoid'):
        return [node.input[0]]
    return list(node.input)

def visit(name):
    global offset
    stack = [(name, False)]
    while stack:
        current, ready = stack.pop()
        node = producer.get(current)
        if node is None or current in seen:
            continue
        inputs = real_inputs(node)
        if not ready:
            stack.append((current, True))
            stack.extend((i, False) for i in reversed(inputs))
            continue
        seen.add(current)
        a = attrs(node)
        op = {'o': current, 'i': inputs}
        if node.op_type == 'Conv':
            kernel = weights[node.input[1]].astype(np.float16)   # [ki, be, h, w]
            bias = weights[node.input[2]].astype(np.float16)
            assert a['group'] == 1 and a['strides'] == [1, 1]
            assert a['pads'] == [d * (k // 2) for d, k in zip(a['dilations'], a['kernel_shape'])] * 2
            kernel = kernel.transpose(2, 3, 1, 0)                # tf.js: [h, w, be, ki]
            op.update(t='conv', s=list(kernel.shape), d=a['dilations'][0], w=offset)
            blob.extend([kernel.tobytes(), bias.tobytes()])
            offset += kernel.size + bias.size
        elif node.op_type == 'MaxPool':
            assert a['kernel_shape'] == [2, 2] and a['strides'] == [2, 2] and a['ceil_mode'] == 1
            op['t'] = 'pool'
        elif node.op_type == 'Resize':
            assert a['mode'] == b'linear' and a['coordinate_transformation_mode'] == b'pytorch_half_pixel'
            op['t'] = 'resize'
            # A célméret mindig egy másik réteg mérete: a méretet kiszámoló Shape bemenete.
            queue, shapes = [node.input[3]], []
            while queue:
                parent = producer.get(queue.pop())
                if parent is None:
                    continue
                if parent.op_type == 'Shape':
                    shapes.append(parent.input[0])
                else:
                    queue.extend(parent.input)
            op['like'] = [s for s in shapes if s != node.input[0]] or [graph.input[0].name]
        elif node.op_type == 'Concat':
            assert a['axis'] == 1
            op['t'] = 'concat'
        else:
            op['t'] = {'Relu': 'relu', 'Add': 'add', 'Sigmoid': 'sigmoid'}[node.op_type]
        ops.append(op)

visit(final)
for op in ops:
    if op['t'] == 'resize':
        assert len(set(op['like'])) == 1, op
        op['like'] = op['like'][0]
with open(target + '/weights.bin', 'wb') as f:
    f.write(b''.join(blob))
with open(target + '/model.json', 'w') as f:
    json.dump({'input': graph.input[0].name, 'output': final, 'size': 320, 'ops': ops}, f, separators=(',', ':'))
print(len(ops), 'művelet,', offset, 'súly')
